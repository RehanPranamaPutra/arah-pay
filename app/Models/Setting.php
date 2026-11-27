<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan umum (key-value). Nilai bawaan di DEFAULTS; yang tersimpan di database menimpanya.
 * Aturan yang belum dikonfirmasi klien sengaja ditaruh di sini supaya mudah diubah.
 */
class Setting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'general_ot_rate' => null,        // tarif lembur umum per jam (Rp)
        'general_daily_wage' => null,     // upah harian umum (Rp)
        'normal_work_hours' => '8',       // 1 hari kerja = 8 jam
        'six_hour_threshold' => '6',      // 6 jam lembur = 1 upah harian
        'cap_work_hours' => '8',          // [konfirmasi] jam kerja dibayar maks per hari; kelebihan masuk lembur
        'ot_rounding' => 'floor_hour',    // [konfirmasi] floor_hour | none
        'late_after' => '08:00',          // [konfirmasi] masuk Sesi I setelah jam ini ditandai terlambat
        'cash_advance_carry_over' => '1', // [konfirmasi] sisa kasbon > gaji dibawa ke bulan berikutnya
    ];

    /** @var array<string, string|null>|null */
    private static ?array $cache = null;

    /** @return array<string, string|null> */
    public static function values(): array
    {
        if (self::$cache === null) {
            self::$cache = array_merge(self::DEFAULTS, self::query()->pluck('value', 'key')->all());
        }

        return self::$cache;
    }

    public static function get(string $key): ?string
    {
        return self::values()[$key] ?? null;
    }

    /** @param array<string, string|int|null> $values */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            self::query()->updateOrCreate(['key' => $key], ['value' => $value === '' || $value === null ? null : (string) $value]);
        }

        self::flushCache();
    }

    public static function flushCache(): void
    {
        self::$cache = null;
    }
}
