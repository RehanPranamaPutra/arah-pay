<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Worker extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const FOREMAN_POSITION = 'Mandor';

    /** Saran jabatan saat mengetik. Jabatan diisi manual, jadi boleh di luar daftar ini. */
    public const POSITIONS = ['Welder', 'Elektrik', 'Tukang', 'Helper', 'Administrasi', 'Supervisor', 'Mandor'];

    protected $fillable = [
        'name', 'nik', 'address', 'position', 'daily_wage', 'foreman_id',
        'ot_rate_override', 'ot_day_hours_override',
        'group_ot_rate', 'group_daily_wage', 'group_ot_day_hours', 'status',
    ];

    protected function casts(): array
    {
        return [
            'daily_wage' => 'integer',
            'ot_rate_override' => 'integer',
            'ot_day_hours_override' => 'float',
            'group_ot_rate' => 'integer',
            'group_daily_wage' => 'integer',
            'group_ot_day_hours' => 'float',
        ];
    }

    /** Jabatan yang pernah dipakai + saran bawaan, untuk daftar saran di form. */
    public static function positionSuggestions(): array
    {
        return collect(self::POSITIONS)
            ->merge(self::query()->distinct()->orderBy('position')->pluck('position'))
            ->filter()
            ->unique(fn ($p) => strtolower($p))
            ->values()
            ->all();
    }

    /** Tulis "mandor"/"MANDOR" sebagai "Mandor" supaya kelompok tetap terbaca. */
    public static function normalizePosition(?string $position): string
    {
        $position = trim(preg_replace('/\s+/', ' ', (string) $position));

        return strtolower($position) === strtolower(self::FOREMAN_POSITION) ? self::FOREMAN_POSITION : $position;
    }

    /** Cari mandor dari nama yang diketik (tidak peduli huruf besar/kecil). */
    public static function findForemanByName(?string $name): ?self
    {
        $name = trim((string) $name);

        return $name === '' ? null : self::foremen()->whereRaw('LOWER(name) = ?', [strtolower($name)])->first();
    }

    public function foreman(): BelongsTo
    {
        return $this->belongsTo(Worker::class, 'foreman_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(Worker::class, 'foreman_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function cashAdvances(): HasMany
    {
        return $this->hasMany(CashAdvance::class);
    }

    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeForemen(Builder $query): void
    {
        $query->where('position', self::FOREMAN_POSITION);
    }

    public function isForeman(): bool
    {
        return strtolower((string) $this->position) === strtolower(self::FOREMAN_POSITION);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /** Pekerja yang memegang pengaturan kelompok: mandor sendiri, atau mandor dari anggota. */
    public function groupOwner(): ?Worker
    {
        return $this->isForeman() ? $this : $this->foreman;
    }

    /** Kunci kelompok untuk laporan per mandor (sama seperti prototipe). */
    public function groupKey(): string
    {
        if ($this->isForeman()) {
            return (string) $this->id;
        }

        return $this->foreman_id ? (string) $this->foreman_id : 'none';
    }

    public function groupLabel(): string
    {
        return $this->groupOwner()?->name ?? 'Belum ditetapkan ke mandor';
    }

    public function statusLabel(): string
    {
        return $this->isActive() ? 'Aktif' : 'Nonaktif';
    }

    public function hasRecords(): bool
    {
        return $this->attendances()->exists()
            || $this->cashAdvances()->exists()
            || $this->deductions()->exists();
    }
}
