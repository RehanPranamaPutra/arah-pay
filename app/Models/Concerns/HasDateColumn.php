<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Carbon;

/**
 * Simpan kolom `date` sebagai "Y-m-d" murni, supaya filter per bulan
 * (whereBetween) sama hasilnya di MySQL dan SQLite (test).
 */
trait HasDateColumn
{
    protected function date(): Attribute
    {
        return Attribute::make(
            set: fn ($value) => $value === null ? null : Carbon::parse($value)->toDateString(),
        );
    }
}
