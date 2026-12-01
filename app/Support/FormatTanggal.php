<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

/**
 * Satu-satunya tempat yang menentukan cara tanggal ditulis di seluruh
 * aplikasi, selalu berbahasa Indonesia (nama bulan: "Desember", bukan
 * "December"), apa pun nilai APP_LOCALE.
 *
 *   panjang()  => "1 Desember 2026, 16:55"   (tanggal + jam)
 *   tanggal()  => "1 Desember 2026"          (tanggal saja)
 *   ringkas()  => "1 Des 2026"               (tanggal saja, bulan singkat)
 *
 * Semua method mengembalikan null bila nilainya kosong, sehingga di view
 * bisa dipakai bersama `?? 'Tanpa batas waktu'`.
 */
class FormatTanggal
{
    public const POLA_PANJANG = 'j F Y, H:i';
    public const POLA_TANGGAL = 'j F Y';
    public const POLA_RINGKAS = 'j M Y';

    public static function panjang(DateTimeInterface|string|null $waktu): ?string
    {
        return self::format($waktu, self::POLA_PANJANG);
    }

    public static function tanggal(DateTimeInterface|string|null $waktu): ?string
    {
        return self::format($waktu, self::POLA_TANGGAL);
    }

    public static function ringkas(DateTimeInterface|string|null $waktu): ?string
    {
        return self::format($waktu, self::POLA_RINGKAS);
    }

    private static function format(DateTimeInterface|string|null $waktu, string $pola): ?string
    {
        if ($waktu === null || $waktu === '') {
            return null;
        }

        return Carbon::parse($waktu)->locale('id')->translatedFormat($pola);
    }
}
