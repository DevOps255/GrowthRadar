<?php
namespace App\Jobs;

use App\Support\{SafeUrl, Sitemap};
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\{DB, Http};
use Symfony\Component\DomCrawler\{Crawler, UriResolver};

class AuditSite implements ShouldQueue
{
    use Queueable;
    public $timeout = 600;
    private array $issues = [];

    public function __construct(public int $auditId, public string $url) {}

    private function add(string $type, string $url): void { $this->issues[] = compact('type', 'url'); }

    private function fetch(string $url): ?\Illuminate\Http\Client\Response {
        $options = SafeUrl::options($url);
        return $options ? Http::timeout(10)->withoutRedirecting()->withOptions($options)->get($url) : null;
    }

    // Lit /sitemap.xml et jusqu'à 5 sous-sitemaps
    private function sitemap(string $root): array {
        $files = ["$root/sitemap.xml"]; $urls = [];
        for ($i = 0; $i < count($files) && $i < 6; $i++) {
            try { $res = $this->fetch($files[$i]); } catch (\Throwable) { $res = null; }
            if (!$res?->successful()) { $this->add('Sitemap introuvable ou redirigé', $files[$i]); continue; }
            $body = $res->body();
            if (str_starts_with($body, "\x1f\x8b")) $body = (string) @gzdecode($body, 10_000_000); // .gz, taille bornée
            $map = Sitemap::parse($body);
            if (!$map) { $this->add('Sitemap XML invalide', $files[$i]); continue; }
            if ($map['index']) array_push($files, ...$map['urls']);
            else array_push($urls, ...$map['urls']);
        }
        return array_unique($urls);
    }

    // Vérifie au plus 50 liens sortants. 401, 403 et 429 bloquent souvent les robots : ignorés.
    private function checkExternal(array $links, float $deadline): void {
        foreach (array_slice($links, 0, 50, true) as $link => $from) {
            if (microtime(true) > $deadline) return;
            try { $res = $this->fetch($link); } catch (\Throwable) { $this->add('Lien externe injoignable', "$link (depuis $from)"); continue; }
            if ($res && $res->status() >= 400 && !in_array($res->status(), [401, 403, 429])) {
                $this->add('Lien externe cassé '.$res->status(), "$link (depuis $from)");
            }
        }
    }

    // Sans ceci, un audit planté reste « en cours »
    public function failed(?\Throwable $e): void {
        DB::table('audits')->where('id', $this->auditId)->update(['status' => 'échec', 'updated_at' => now()]);
    }

    public function handle(): void {
        $audit = DB::table('audits')->where('id', $this->auditId);
        $audit->update(['status' => 'en cours']);
        $host = parse_url($this->url, PHP_URL_HOST);
        $root = parse_url($this->url, PHP_URL_SCHEME)."://$host";
        $start = parse_url($this->url, PHP_URL_PATH) ? $this->url : $this->url.'/';
        $deadline = microtime(true) + 420; // garde du temps pour PageSpeed avant le délai du job
        $mapped = array_values(array_filter($this->sitemap($root), fn ($u) => parse_url($u, PHP_URL_HOST) === $host));
        $queue = [$start]; $seen = [$start => true]; $desc = []; $pages = 0;
        $linked = []; $external = []; $html = [];

        for ($i = 0; $i < 100 && microtime(true) < $deadline; $i++) {
            // Les pages liées passent d'abord, puis celles connues du seul sitemap
            if ($i === count($queue)) {
                $rest = array_filter($mapped, fn ($u) => !isset($seen[$u]));
                if (!$rest) break;
                $next = reset($rest); $seen[$next] = true; $queue[] = $next;
            }
            $url = $queue[$i];
            try { $res = $this->fetch($url); }
            catch (\Throwable) { $this->add('Page inaccessible', $url); continue; }
            if (!$res) { $this->add('Adresse refusée', $url); continue; }

            $links = [];
            if ($res->redirect()) $links[] = $res->header('Location');
            elseif ($res->failed()) $this->add('Erreur HTTP '.$res->status(), $url);
            elseif (str_contains($res->header('Content-Type'), 'text/html')) {
                $pages++; $html[] = $url;
                $dom = new Crawler($res->body(), $url);
                if (trim($dom->filter('title')->text('')) === '') $this->add('Titre manquant', $url);
                if ($dom->filter('h1')->count() !== 1) $this->add('H1 absent ou multiple', $url);
                $meta = $dom->filter('meta[name="description"]');
                $d = $meta->count() ? trim($meta->attr('content') ?? '') : '';
                if ($d === '') $this->add('Description manquante', $url);
                elseif (isset($desc[$d])) $this->add('Description dupliquée', $url);
                $desc[$d] = true;
                if ($dom->filter('img:not([alt])')->count()) $this->add('Image sans attribut alt', $url);
                $json = $dom->filter('script[type="application/ld+json"]');
                if (!$json->count()) $this->add('Aucune donnée structurée JSON-LD', $url);
                foreach ($json as $node) if (!json_validate($node->textContent)) $this->add('JSON-LD invalide', $url);
                $links = $dom->filter('a[href]')->each(fn ($a) => $a->attr('href'));
            }
            foreach ($links as $href) {
                if (!$href || preg_match('/^(mailto|tel|javascript|data):/i', $href)) continue;
                $next = strtok(UriResolver::resolve($href, $url), '#');
                if (parse_url($next, PHP_URL_HOST) !== $host) {
                    if (preg_match('#^https?://#i', $next)) $external[$next] ??= $url;
                    continue;
                }
                if ($next !== $url) $linked[$next] = true;
                if (!isset($seen[$next])) {
                    $seen[$next] = true; $queue[] = $next;
                }
            }
        }

        if ($mapped) {
            foreach (array_diff($html, $mapped) as $u) $this->add('Page absente du sitemap', $u);
            // Fiable seulement si l'exploration est allée au bout
            if (count($queue) < 100 && microtime(true) < $deadline) {
                foreach ($mapped as $u) if ($u !== $start && isset($seen[$u]) && !isset($linked[$u])) $this->add('Page orpheline (aucun lien interne)', $u);
            }
        }
        $this->checkExternal($external, $deadline);

        $scores = [];
        foreach (['mobile', 'desktop'] as $strategy) {
            try {
                $r = Http::timeout(75)->get('https://www.googleapis.com/pagespeedonline/v5/runPagespeed',
                    array_filter(['url' => $this->url, 'strategy' => $strategy, 'key' => env('PAGESPEED_KEY')]));
                $score = $r->json('lighthouseResult.categories.performance.score');
                if ($score !== null) $scores[$strategy] = (int) round($score * 100);
            } catch (\Throwable) {}
        }

        $audit->update(['status' => 'terminé', 'pages' => $pages, 'perf' => $scores['mobile'] ?? null, 'perf_desktop' => $scores['desktop'] ?? null,
            'issues' => json_encode($this->issues), 'updated_at' => now()]);
    }
}
