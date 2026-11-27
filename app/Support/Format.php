<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Format tampilan Indonesia: Rp170.000, 25/11/2026, 0,625.
 */
class Format
{
    public static function rupiah(int|float|string|null $amount): string
    {
        $amount = (float) ($amount ?? 0);
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp'.number_format(abs(round($amount)), 0, ',', '.');
    }

    public static function date(CarbonInterface|string|null $date): string
    {
        if (blank($date)) {
            return '-';
        }

        return Carbon::parse($date)->format('d/m/Y');
    }

    public static function number(int|float|string|null $value, int $maxDecimals = 3): string
    {
        $formatted = number_format((float) ($value ?? 0), $maxDecimals, ',', '.');

        return str_contains($formatted, ',') ? rtrim(rtrim($formatted, '0'), ',') : $formatted;
    }

    /** Angka dengan minimal satu desimal, seperti Excel Laporan Kerja klien: 3 → "3,0", 1,625 → "1,625". */
    public static function decimal(int|float|string|null $value): string
    {
        $formatted = self::number($value);

        return str_contains($formatted, ',') ? $formatted : $formatted.',0';
    }

    public static function hours(int|float|string|null $value): string
    {
        return self::number($value, 2).' jam';
    }
}
