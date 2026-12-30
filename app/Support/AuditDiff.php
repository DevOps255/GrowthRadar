<?php
namespace App\Support;

final class AuditDiff
{
    /** @return array{0: array, 1: array, 2: array} problèmes actuels, nouveaux, plus détectés */
    public static function compare(object $audit, ?object $previous): array
    {
        $lines = fn (object $a) => array_map(fn ($i) => "$i->type|$i->url", json_decode($a->issues ?? '[]'));
        $now = $lines($audit);
        $before = $previous ? $lines($previous) : null;
        return [$now, $before === null ? [] : array_diff($now, $before), $before === null ? [] : array_diff($before, $now)];
    }
}
