<?php

namespace App\Support;

class Terbilang
{
    public static function rupiah(float $amount): string
    {
        $number = (int) round($amount);

        return ucwords($number > 0 ? self::words($number) : 'nol').' Rupiah';
    }

    private static function words(int $n): string
    {
        $units = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];
        $join = fn (string $head, int $rest) => trim($head.' '.($rest > 0 ? self::words($rest) : ''));

        return match (true) {
            $n < 12 => $units[$n],
            $n < 20 => $units[$n - 10].' belas',
            $n < 100 => $join($units[intdiv($n, 10)].' puluh', $n % 10),
            $n < 200 => $join('seratus', $n - 100),
            $n < 1000 => $join($units[intdiv($n, 100)].' ratus', $n % 100),
            $n < 2000 => $join('seribu', $n - 1000),
            $n < 1000000 => $join(self::words(intdiv($n, 1000)).' ribu', $n % 1000),
            $n < 1000000000 => $join(self::words(intdiv($n, 1000000)).' juta', $n % 1000000),
            $n < 1000000000000 => $join(self::words(intdiv($n, 1000000000)).' miliar', $n % 1000000000),
            default => $join(self::words(intdiv($n, 1000000000000)).' triliun', $n % 1000000000000),
        };
    }
}