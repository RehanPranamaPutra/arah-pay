<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;

/** Periode gaji = 1 bulan kalender, ditulis "Y-m" di URL dan form. */
class Month
{
    public static function parse(?string $value): CarbonImmutable
    {
        if ($value && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $value)) {
            return CarbonImmutable::createFromFormat('!Y-m', $value)->startOfMonth();
        }

        return CarbonImmutable::now()->startOfMonth();
    }

    public static function key(CarbonImmutable $month): string
    {
        return $month->format('Y-m');
    }

    /** "Juli 2024" */
    public static function label(CarbonImmutable $month): string
    {
        return $month->locale('id')->translatedFormat('F Y');
    }

    /** Semua tanggal dalam bulan, termasuk tanggal kosong. */
    public static function days(CarbonImmutable $month): CarbonPeriod
    {
        return CarbonPeriod::create($month->startOfMonth(), $month->endOfMonth()->startOfDay());
    }
}
