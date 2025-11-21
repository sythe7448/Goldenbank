<?php

namespace App\Support;

final class Currency
{
    // Store in copper
    public const DENOMS = [
        'bar'    => 972,
        'crown'  => 324,
        'bit'    => 54,
        'piece'  => 18,
        'tower'  => 3,
        'copper' => 1,
    ];

    /** Convert a breakdown to copper (negative not allowed here) */
    public static function toCopper(array $parts): int
    {
        $total = 0;
        foreach (self::DENOMS as $k => $value) {
            $qty = (int)($parts[$k] ?? 0);
            if ($qty < 0) {
                throw new \InvalidArgumentException("Negative $k not allowed.");
            }
            $total += $qty * $value;
        }
        return $total;
    }

    /** Greedy split copper into denominations (handles negative by sign) */
    public static function split(int $copper): array
    {
        $sign = $copper < 0 ? -1 : 1;
        $c = abs($copper);

        $out = [];
        foreach (self::DENOMS as $k => $value) {
            $out[$k] = intdiv($c, $value);
            $c -= $out[$k] * $value;
        }

        if ($sign < 0) {
            foreach ($out as $k => $v) $out[$k] = -$v;
        }

        return $out;
    }

    /** Human formatter like "1 bar, 2 crown, 4 tower" (skips zeros) */
    public static function format(int $copper): string
    {
        if ($copper === 0) return '0 copper';

        $neg = $copper < 0 ? '-' : '';
        $parts = self::split($copper * ($neg ? -1 : 1));

        $chunks = [];
        foreach (['bar','crown','bit','piece','tower','copper'] as $k) {
            $q = $parts[$k];
            if ($q) $chunks[] = $q.' '.$k.($q === 1 ? '' : 's');
        }

        return $neg . implode(', ', $chunks);
    }
}
