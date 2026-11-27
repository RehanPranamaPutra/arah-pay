<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\Worker;
use App\Support\Format;

/**
 * Satu-satunya tempat rumus gaji ArahPay.
 * Semua halaman, laporan, dan ekspor wajib memakai kelas ini.
 *
 * Kelas ini murni (tanpa query database): data presensi masuk sebagai array,
 * hasil keluar sebagai array. Pengambilan data dilakukan oleh PayrollService.
 */
class PayrollCalculator
{
    private function __construct(
        private readonly int $normalMinutes,
        private readonly float $generalOtDayHours,
        private readonly int $capMinutes,
        private readonly string $otRounding,
        private readonly ?int $generalDailyWage,
        private readonly ?int $generalOtRate,
        private readonly bool $carryOver,
    ) {}

    /** @param array<string, string|null> $values nilai dari tabel settings (boleh sebagian) */
    public static function fromSettings(array $values = []): self
    {
        $v = array_merge(Setting::DEFAULTS, $values);

        return new self(
            normalMinutes: (int) round(((float) $v['normal_work_hours']) * 60),
            generalOtDayHours: (float) $v['six_hour_threshold'],
            capMinutes: (int) round(((float) $v['cap_work_hours']) * 60),
            otRounding: (string) $v['ot_rounding'],
            generalDailyWage: self::nullableInt($v['general_daily_wage']),
            generalOtRate: self::nullableInt($v['general_ot_rate']),
            carryOver: (bool) (int) $v['cash_advance_carry_over'],
        );
    }

    public function carriesOver(): bool
    {
        return $this->carryOver;
    }

    /**
     * Prioritas: pekerja → kelompok mandor → pengaturan umum.
     * ot_day_hours = "lembur X jam = 1 hari"; 0 = semua lembur dibayar per jam.
     *
     * @param  array{daily_wage: ?int, ot_rate: ?int, ot_day_hours: int|float|null}  $worker
     * @param  array{daily_wage: ?int, ot_rate: ?int, ot_day_hours: int|float|null}  $group
     * @return array{daily_wage: ?int, ot_rate: ?int, ot_day_hours: float}
     */
    public function resolveRates(array $worker, array $group): array
    {
        return [
            'daily_wage' => $worker['daily_wage'] ?? $group['daily_wage'] ?? $this->generalDailyWage,
            'ot_rate' => $worker['ot_rate'] ?? $group['ot_rate'] ?? $this->generalOtRate,
            'ot_day_hours' => (float) ($worker['ot_day_hours'] ?? $group['ot_day_hours'] ?? $this->generalOtDayHours),
        ];
    }

    /** @return array{daily_wage: ?int, ot_rate: ?int, ot_day_hours: float} */
    public function ratesFor(Worker $worker): array
    {
        $owner = $worker->groupOwner();

        return $this->resolveRates(
            worker: [
                'daily_wage' => $worker->daily_wage,
                'ot_rate' => $worker->ot_rate_override,
                'ot_day_hours' => $worker->ot_day_hours_override,
            ],
            group: [
                'daily_wage' => $owner?->group_daily_wage,
                'ot_rate' => $owner?->group_ot_rate,
                'ot_day_hours' => $owner?->group_ot_day_hours,
            ],
        );
    }

    /** Teks aturan lembur untuk tampilan, misal "Lembur 6 jam = 1 hari". */
    public static function otRuleLabel(float $dayHours): string
    {
        return $dayHours > 0
            ? 'Lembur '.Format::number($dayHours, 2).' jam = 1 hari'
            : 'Semua lembur per jam';
    }

    /** Rincian jam lembur satu hari, misal "8 jam (1 hari + 2 jam)". */
    public static function otHoursLabel(array $day): string
    {
        $label = Format::hours($day['ot_hours']);

        if ($day['ot_day_count'] > 0) {
            $label .= ' (1 hari'.($day['ot_extra_hours'] > 0 ? ' + '.Format::hours($day['ot_extra_hours']) : '').')';
        }

        return $label;
    }

    /**
     * Hitung satu hari.
     *
     * @param  array  $input  status, session1_in/out, session2_in/out, ot_start, ot_end (jam "HH:MM")
     * @param  array{daily_wage: ?int, ot_rate: ?int, ot_day_hours: float}  $rates
     */
    public function calculateDay(array $input, array $rates): array
    {
        $s1 = self::minutesBetween($input['session1_in'] ?? null, $input['session1_out'] ?? null);
        $s2 = self::minutesBetween($input['session2_in'] ?? null, $input['session2_out'] ?? null);
        $otRecorded = self::minutesBetween($input['ot_start'] ?? null, $input['ot_end'] ?? null);

        $result = [
            'present' => ($input['status'] ?? null) === 'hadir',
            'session1_hours' => 0.0,
            'session2_hours' => 0.0,
            'work_minutes' => 0,
            'work_hours' => 0.0,
            'paid_hours' => 0.0,
            'days' => 0.0,
            'ot_hours' => 0.0,
            'ot_day_count' => 0,
            'ot_extra_hours' => 0.0,
            'work_pay' => 0,
            'ot_pay' => 0,
            'total' => 0,
            'warnings' => [],
        ];

        // Hanya status hadir yang dibayar.
        if (! $result['present']) {
            return $result;
        }

        $workMinutes = $s1 + $s2;
        $paidMinutes = min($workMinutes, $this->capMinutes);
        $excessMinutes = max(0, $workMinutes - $this->capMinutes);

        $otMinutes = $this->roundOvertime($otRecorded + $excessMinutes);

        // Lembur X jam pertama = 1 hari (1 upah harian), sisanya per jam. X = 0: semua per jam.
        $dayMinutes = (int) round(((float) $rates['ot_day_hours']) * 60);
        $otAsDay = $dayMinutes > 0 && $otMinutes >= $dayMinutes;
        $hourlyMinutes = $otAsDay ? $otMinutes - $dayMinutes : $otMinutes;

        $wage = $rates['daily_wage'];
        $rate = $rates['ot_rate'];
        $warnings = [];

        if (($paidMinutes > 0 || $otAsDay) && $wage === null) {
            $warnings[] = 'Upah harian belum diisi';
        }
        if ($hourlyMinutes > 0 && $rate === null) {
            $warnings[] = 'Tarif lembur belum diisi';
        }

        $wage ??= 0;
        $rate ??= 0;

        $workPay = (int) round($paidMinutes * $wage / $this->normalMinutes);
        $otPay = ($otAsDay ? $wage : 0) + (int) round($hourlyMinutes * $rate / 60);

        return array_merge($result, [
            'session1_hours' => round($s1 / 60, 2),
            'session2_hours' => round($s2 / 60, 2),
            'work_minutes' => $workMinutes,
            'work_hours' => round($workMinutes / 60, 2),
            'paid_hours' => round($paidMinutes / 60, 2),
            'days' => round($paidMinutes / $this->normalMinutes, 3),
            'ot_hours' => round($otMinutes / 60, 2),
            'ot_day_count' => $otAsDay ? 1 : 0,
            'ot_extra_hours' => round($hourlyMinutes / 60, 2),
            'work_pay' => $workPay,
            'ot_pay' => $otPay,
            'total' => $workPay + $otPay,
            'warnings' => $warnings,
        ]);
    }

    /**
     * Jumlahkan satu bulan dan hitung gaji bersih.
     *
     * @param  array<int, array>  $days  hasil calculateDay()
     * @param  int  $carryIn  sisa kasbon/potongan bulan lalu
     */
    public function summarize(array $days, int $cashAdvance, int $deduction, int $carryIn = 0): array
    {
        $sum = fn (string $key) => array_sum(array_column($days, $key));

        $workPay = (int) $sum('work_pay');
        $otPay = (int) $sum('ot_pay');
        $gross = $workPay + $otPay;
        $net = $gross - $cashAdvance - $carryIn - $deduction;
        $carryOut = 0;

        $warnings = [];
        foreach ($days as $day) {
            foreach ($day['warnings'] as $warning) {
                $warnings[$warning] = $warning;
            }
        }

        if ($net < 0) {
            if ($this->carryOver) {
                $carryOut = -$net;
                $net = 0;
                $warnings[] = 'Potongan melebihi gaji. Sisa '.Format::rupiah($carryOut).' dibawa ke bulan berikutnya.';
            } else {
                $warnings[] = 'Gaji bersih minus '.Format::rupiah(-$net).'.';
            }
        }

        return [
            'days_present' => count(array_filter($days, fn ($d) => $d['present'])),
            'work_hours' => round($sum('paid_hours'), 2),
            'paid_days' => round($sum('days'), 3),
            'ot_hours' => round($sum('ot_hours'), 2),
            'work_pay' => $workPay,
            'ot_pay' => $otPay,
            'gross' => $gross,
            'cash_advance' => $cashAdvance,
            'carry_in' => $carryIn,
            'deduction' => $deduction,
            'net' => $net,
            'carry_out' => $carryOut,
            'warnings' => array_values($warnings),
        ];
    }

    /** Selisih menit antara dua jam "HH:MM". Melewati tengah malam dihitung benar (20:00–02:00 = 360). */
    public static function minutesBetween(?string $start, ?string $end): int
    {
        if (blank($start) || blank($end)) {
            return 0;
        }

        $diff = self::toMinutes($end) - self::toMinutes($start);

        return $diff < 0 ? $diff + 1440 : $diff;
    }

    private static function toMinutes(string $time): int
    {
        [$h, $m] = array_map('intval', array_pad(explode(':', $time), 2, 0));

        return $h * 60 + $m;
    }

    private function roundOvertime(int $minutes): int
    {
        return match ($this->otRounding) {
            'none' => $minutes,
            default => intdiv($minutes, 60) * 60, // floor_hour
        };
    }

    private static function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
