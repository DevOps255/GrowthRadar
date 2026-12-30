<?php
namespace App\Support;

final class SafeUrl
{
    // Renvoie les options cURL qui figent l'IP vérifiée, ou null si l'adresse est refusée.
    // IPv4 seulement : un site uniquement IPv6 est refusé.
    public static function options(string $url): ?array
    {
        $p = parse_url($url);
        $scheme = strtolower($p['scheme'] ?? '');
        $host = $p['host'] ?? '';
        $port = $p['port'] ?? ($scheme === 'https' ? 443 : 80);
        if (!in_array($scheme, ['http', 'https']) || !$host || !in_array($port, [80, 443])) return null;

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_GLOBAL_RANGE)) return null;
        }
        return $ips ? ['curl' => [CURLOPT_RESOLVE => ["$host:$port:$ips[0]"]]] : null;
    }
}
