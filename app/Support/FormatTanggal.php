<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Pembantu format tanggal berbahasa Indonesia. Sebelumnya pola
 * Carbon::parse(...)->locale('id')->translatedFormat(...) ditulis ulang
 * di tiap service dan controller.
 */
class FormatTanggal
{
    /** Tanggal dan jam ringkas, mis. "5 Des 2026, 23:59". */
    public static function panjang(mixed $waktu): string
    {
        return self::lokal($waktu)->translatedFormat('j M Y, H:i');
    }

    /** Tanggal dan jam dengan nama bulan penuh, mis. "5 Desember 2026, 23:59". */
    public static function lengkap(mixed $waktu): string
    {
        return self::lokal($waktu)->translatedFormat('j F Y, H:i');
    }

    /** Tanggal ringkas tanpa jam, mis. "5 Des 2026". */
    public static function tanggal(mixed $waktu): string
    {
        return self::lokal($waktu)->translatedFormat('j M Y');
    }

    private static function lokal(mixed $waktu): Carbon
    {
        return Carbon::parse($waktu)->locale('id');
    }
}
