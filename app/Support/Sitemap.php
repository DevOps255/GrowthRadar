<?php
namespace App\Support;

final class Sitemap
{
    /** @return array{index: bool, urls: string[]}|null null si le XML n'est pas un sitemap */
    public static function parse(string $xml): ?array
    {
        $previous = libxml_use_internal_errors(true);
        $doc = simplexml_load_string($xml, options: LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$doc || !in_array($doc->getName(), ['urlset', 'sitemapindex'])) return null;
        $urls = [];
        foreach ($doc->children() as $node) {
            if ($loc = trim((string) $node->loc)) $urls[] = $loc;
        }
        return ['index' => $doc->getName() === 'sitemapindex', 'urls' => $urls];
    }
}
