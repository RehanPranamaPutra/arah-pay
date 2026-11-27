<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\CashAdvance;
use App\Models\Deduction;
use App\Models\Setting;
use App\Models\Worker;
use App\Support\Month;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Mengambil data dari database lalu menghitungnya lewat PayrollCalculator.
 * Tidak ada rumus gaji di sini; rumus hanya ada di PayrollCalculator.
 */
class PayrollService
{
    private PayrollCalculator $calculator;

    public function __construct()
    {
        $this->calculator = PayrollCalculator::fromSettings(Setting::values());
    }

    public function calculator(): PayrollCalculator
    {
        return $this->calculator;
    }

    /**
     * Gaji semua pekerja untuk satu bulan: pekerja aktif + pekerja nonaktif yang punya data di bulan itu.
     *
     * @return Collection<int, array>
     */
    public function forMonth(CarbonImmutable $month): Collection
    {
        [$from, $to] = [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()];
        $inMonth = fn ($q) => $q->whereBetween('date', [$from, $to]);

        $workers = Worker::with('foreman')
            ->where(fn ($q) => $q->active()
                ->orWhereHas('attendances', $inMonth)
                ->orWhereHas('cashAdvances', $inMonth)
                ->orWhereHas('deductions', $inMonth))
            ->orderBy('name')
            ->get();

        $ids = $workers->pluck('id');
        $attendances = Attendance::whereIn('worker_id', $ids)->whereBetween('date', [$from, $to])->get()->groupBy('worker_id');
        $cash = CashAdvance::whereIn('worker_id', $ids)->whereBetween('date', [$from, $to])->groupBy('worker_id')->selectRaw('worker_id, SUM(amount) as total')->pluck('total', 'worker_id');
        $deductions = Deduction::whereIn('worker_id', $ids)->whereBetween('date', [$from, $to])->groupBy('worker_id')->selectRaw('worker_id, SUM(amount) as total')->pluck('total', 'worker_id');

        return $workers->map(fn (Worker $worker) => $this->buildItem(
            $worker,
            $attendances->get($worker->id, collect()),
            (int) ($cash[$worker->id] ?? 0),
            (int) ($deductions[$worker->id] ?? 0),
            $this->carryInFor($worker, $month),
        ));
    }

    /**
     * Gaji satu pekerja + baris per tanggal (untuk Laporan Kerja).
     */
    public function forWorker(Worker $worker, CarbonImmutable $month): array
    {
        [$from, $to] = [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()];

        $attendances = $worker->attendances()->whereBetween('date', [$from, $to])->get();
        $item = $this->buildItem(
            $worker,
            $attendances,
            (int) $worker->cashAdvances()->whereBetween('date', [$from, $to])->sum('amount'),
            (int) $worker->deductions()->whereBetween('date', [$from, $to])->sum('amount'),
            $this->carryInFor($worker, $month),
        );

        $byDate = $attendances->keyBy(fn (Attendance $a) => $a->date->toDateString());
        $item['rows'] = collect(Month::days($month))->map(function ($date) use ($byDate, $item) {
            $attendance = $byDate->get($date->toDateString());

            return [
                'date' => CarbonImmutable::instance($date),
                'attendance' => $attendance,
                'result' => $attendance ? $item['results'][$attendance->id] : null,
            ];
        })->values();

        return $item;
    }

    /**
     * Tabel presensi harian: satu tanggal, dikelompokkan per mandor, dengan subtotal.
     *
     * @return array{groups: Collection, total: array}
     */
    public function forDate(CarbonImmutable $date): array
    {
        $attendances = Attendance::with('worker.foreman')
            ->whereDate('date', $date->toDateString())
            ->get();

        $rows = $attendances->map(function (Attendance $a) {
            $result = $this->calculator->calculateDay($a->toCalculatorInput(), $this->calculator->ratesFor($a->worker));

            return ['worker' => $a->worker, 'attendance' => $a, 'result' => $result];
        });

        $totals = fn (Collection $rows) => [
            'present' => $rows->where('result.present', true)->count(),
            'work_hours' => $rows->sum('result.paid_hours'),
            'ot_hours' => $rows->sum('result.ot_hours'),
            'work_pay' => $rows->sum('result.work_pay'),
            'ot_pay' => $rows->sum('result.ot_pay'),
            'total' => $rows->sum('result.total'),
        ];

        $groups = $this->group($rows, fn ($row) => $row['worker'])
            ->map(fn ($g) => $g + ['totals' => $totals($g['rows'])]);

        return ['groups' => $groups, 'total' => $totals($rows)];
    }

    /**
     * Kelompokkan baris per mandor (mandor di urutan pertama kelompoknya).
     *
     * @param  callable(mixed): Worker  $workerOf
     * @return Collection<int, array{key: string, label: string, rows: Collection}>
     */
    public function group(Collection $rows, callable $workerOf): Collection
    {
        return $rows
            ->groupBy(fn ($row) => $workerOf($row)->groupKey())
            ->map(fn (Collection $groupRows, string $key) => [
                'key' => $key,
                'label' => $workerOf($groupRows->first())->groupLabel(),
                'rows' => $groupRows->sortBy(fn ($row) => [! $workerOf($row)->isForeman(), $workerOf($row)->name])->values(),
            ])
            ->sortBy(fn ($g) => [$g['key'] === 'none', $g['label']])
            ->values();
    }

    private function buildItem(Worker $worker, Collection $attendances, int $cashAdvance, int $deduction, int $carryIn): array
    {
        $rates = $this->calculator->ratesFor($worker);

        $results = $attendances->mapWithKeys(fn (Attendance $a) => [
            $a->id => $this->calculator->calculateDay($a->toCalculatorInput(), $rates),
        ]);

        $summary = $this->calculator->summarize($results->values()->all(), $cashAdvance, $deduction, $carryIn);

        return $summary + [
            'worker' => $worker,
            'rates' => $rates,
            'results' => $results->all(),
        ];
    }

    /**
     * Sisa kasbon/potongan yang dibawa dari bulan-bulan sebelumnya [konfirmasi].
     * Dihitung ulang dari bulan pertama pekerja punya kasbon/potongan.
     */
    private function carryInFor(Worker $worker, CarbonImmutable $month): int
    {
        if (! $this->calculator->carriesOver()) {
            return 0;
        }

        $before = $month->startOfMonth()->toDateString();
        $first = collect([
            $worker->cashAdvances()->where('date', '<', $before)->min('date'),
            $worker->deductions()->where('date', '<', $before)->min('date'),
        ])->filter()->min();

        if (! $first) {
            return 0;
        }

        $carry = 0;
        for ($m = CarbonImmutable::parse($first)->startOfMonth(); $m->lt($month->startOfMonth()); $m = $m->addMonth()) {
            [$from, $to] = [$m->toDateString(), $m->endOfMonth()->toDateString()];
            $carry = $this->buildItem(
                $worker,
                $worker->attendances()->whereBetween('date', [$from, $to])->get(),
                (int) $worker->cashAdvances()->whereBetween('date', [$from, $to])->sum('amount'),
                (int) $worker->deductions()->whereBetween('date', [$from, $to])->sum('amount'),
                $carry,
            )['carry_out'];
        }

        return $carry;
    }
}
