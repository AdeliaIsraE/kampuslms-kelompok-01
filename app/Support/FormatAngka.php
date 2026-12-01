<?php

namespace App\Support;

/**
 * Penulisan angka nilai sesuai kebiasaan Indonesia: pemisah desimal koma,
 * nol di belakang koma dibuang.
 *
 *   87.50  => "87,5"
 *   100.00 => "100"
 *   62.25  => "62,25"
 */
class FormatAngka
{
    public static function nilai(int|float|string|null $angka, int $desimal = 2): ?string
    {
        if ($angka === null || $angka === '' || ! is_numeric($angka)) {
            return null;
        }

        $teks = number_format((float) $angka, $desimal, ',', '.');

        if ($desimal > 0) {
            $teks = rtrim(rtrim($teks, '0'), ',');
        }

        return $teks;
    }
}
