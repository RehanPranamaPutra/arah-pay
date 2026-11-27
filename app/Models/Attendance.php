<?php

namespace App\Models;

use App\Models\Concerns\HasDateColumn;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use HasDateColumn, HasFactory;

    public const STATUS_PRESENT = 'hadir';

    public const STATUSES = [
        'hadir' => 'Hadir',
        'izin' => 'Izin',
        'sakit' => 'Sakit',
        'alpa' => 'Alpa',
    ];

    /** Kolom jam yang disimpan sebagai TIME. */
    public const TIME_FIELDS = ['session1_in', 'session1_out', 'session2_in', 'session2_out', 'ot_start', 'ot_end'];

    protected $fillable = [
        'worker_id', 'date', 'status',
        'session1_in', 'session1_out', 'session2_in', 'session2_out',
        'ot_start', 'ot_end',
        'work_location', 'is_late', 'note',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'is_late' => 'boolean',
        ];
    }

    /**
     * [konfirmasi] Terlambat hanya ditandai (tetap dibayar sesuai jam sesi):
     * Hadir dan masuk Sesi I setelah pengaturan `late_after`.
     */
    public static function detectLate(array $data): bool
    {
        $lateAfter = (string) Setting::get('late_after');

        return ($data['status'] ?? null) === self::STATUS_PRESENT
            && $lateAfter !== ''
            && ! empty($data['session1_in'])
            && $data['session1_in'] > $lateAfter;
    }

    public function worker(): BelongsTo
    {
        return $this->belongsTo(Worker::class);
    }

    public function statusLabel(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /** Jam dalam format HH:MM (tanpa detik) untuk form dan tampilan. */
    public function time(string $field, string $separator = ':'): string
    {
        $value = $this->{$field};

        return $value ? str_replace(':', $separator, substr((string) $value, 0, 5)) : '';
    }

    /** Data mentah yang dibutuhkan PayrollCalculator. */
    public function toCalculatorInput(): array
    {
        return [
            'status' => $this->status,
            'session1_in' => $this->time('session1_in'),
            'session1_out' => $this->time('session1_out'),
            'session2_in' => $this->time('session2_in'),
            'session2_out' => $this->time('session2_out'),
            'ot_start' => $this->time('ot_start'),
            'ot_end' => $this->time('ot_end'),
        ];
    }
}
