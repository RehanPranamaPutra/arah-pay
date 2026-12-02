<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\Attendance;
use App\Models\Worker;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

/**
 * Input presensi sekaligus satu kelompok mandor (dokumen klien bagian 1).
 * Jam bawaan 08:00–12:00 dan 13:00–17:00; admin cukup mengubah yang berbeda.
 */
class BulkAttendanceController extends Controller
{
    public const DEFAULTS = [
        'status' => 'hadir',
        'session1_in' => '08:00', 'session1_out' => '12:00',
        'session2_in' => '13:00', 'session2_out' => '17:00',
        'ot_start' => '', 'ot_end' => '', 'work_location' => '', 'note' => '',
    ];

    /** Rentang terpanjang sekali simpan (permintaan klien: isi tanggal 1–5 sekaligus, bisa sebulan). */
    public const MAX_DAYS = 31;

    public function show(Request $request): View
    {
        $date = $this->date($request->query('date'));
        $dateTo = $this->dateTo($date, $request->query('date_to'));
        $isRange = ! $dateTo->equalTo($date);
        $group = (string) $request->query('foreman');
        $members = $group !== '' ? $this->members($group) : collect();

        $existing = Attendance::whereIn('worker_id', $members->pluck('id'))
            ->whereBetween('date', [$date->toDateString(), $dateTo->toDateString()])
            ->get()
            ->groupBy('worker_id');

        return view('attendances.bulk', [
            'date' => $date,
            'dateTo' => $dateTo,
            'isRange' => $isRange,
            'days' => $date->diffInDays($dateTo) + 1,
            'group' => $group,
            'foremen' => Worker::foremen()->active()->orderBy('name')->get(),
            'rows' => $members->map(function (Worker $worker) use ($existing, $isRange) {
                $records = $existing->get($worker->id, collect());
                // Satu tanggal: tampilkan isian yang sudah ada. Rentang: mulai dari jam bawaan.
                $a = $isRange ? null : $records->first();

                $values = $a ? [
                    'status' => $a->status,
                    'session1_in' => $a->time('session1_in'), 'session1_out' => $a->time('session1_out'),
                    'session2_in' => $a->time('session2_in'), 'session2_out' => $a->time('session2_out'),
                    'ot_start' => $a->time('ot_start'), 'ot_end' => $a->time('ot_end'),
                    'work_location' => $a->work_location, 'note' => $a->note,
                ] : self::DEFAULTS;

                return ['worker' => $worker, 'values' => $values, 'exists' => $records->count()];
            }),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'date' => ['required', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date'],
            'foreman' => ['required'],
            'rows' => ['array'],
        ], ['date_to.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.']);

        $date = $this->date($request->input('date'));
        $dateTo = $this->dateTo($date, $request->input('date_to'));
        $isRange = ! $dateTo->equalTo($date);
        $overwrite = ! $isRange || $request->boolean('overwrite');
        $skipSunday = $isRange && $request->boolean('skip_sunday');
        $members = $this->members((string) $request->input('foreman'))->keyBy('id');
        $selected = collect($request->input('rows', []))
            ->filter(fn ($row, $id) => ! empty($row['save']) && $members->has($id));

        $errors = [];
        $payloads = [];

        foreach ($selected as $id => $row) {
            $row = array_merge($row, AttendanceRequest::normalize($row));
            $validator = Validator::make($row, AttendanceRequest::rowRules(), AttendanceRequest::rowMessages());
            $validator->after(fn ($v) => AttendanceRequest::checkHours($v, $row));

            if ($validator->fails()) {
                foreach ($validator->errors()->all() as $message) {
                    $errors[] = $members[$id]->name.': '.$message;
                }

                continue;
            }

            $data = $validator->validated();
            $data['is_late'] = Attendance::detectLate($data);
            $payloads[$id] = $data;
        }

        if ($errors) {
            return back()->withInput()->withErrors($errors);
        }

        $dates = collect(CarbonPeriod::create($date, $dateTo))
            ->map(fn ($day) => CarbonImmutable::instance($day))
            ->reject(fn (CarbonImmutable $day) => $skipSunday && $day->isSunday())
            ->map(fn (CarbonImmutable $day) => $day->toDateString())
            ->values();

        $stats = DB::transaction(function () use ($payloads, $dates, $overwrite) {
            $stats = ['saved' => 0, 'skipped' => 0];
            $existing = Attendance::whereIn('worker_id', array_keys($payloads))
                ->whereIn('date', $dates)
                ->get()
                ->keyBy(fn (Attendance $a) => $a->worker_id.'|'.$a->date->toDateString());

            foreach ($payloads as $workerId => $data) {
                foreach ($dates as $day) {
                    $record = $existing->get($workerId.'|'.$day);
                    if ($record && ! $overwrite) {
                        $stats['skipped']++;

                        continue;
                    }
                    $record
                        ? $record->update($data)
                        : Attendance::create($data + ['worker_id' => $workerId, 'date' => $day]);
                    $stats['saved']++;
                }
            }

            return $stats;
        });

        if (! $isRange) {
            return redirect()
                ->route('attendances.daily', ['date' => $date->toDateString()])
                ->with('success', 'Presensi '.count($payloads).' pekerja disimpan.');
        }

        return redirect()
            ->route('attendances.recap', ['month' => $date->format('Y-m')])
            ->with('success', sprintf(
                'Presensi %s–%s disimpan: %d pekerja × %d hari = %d catatan.%s',
                $date->format('d/m/Y'), $dateTo->format('d/m/Y'), count($payloads), $dates->count(), $stats['saved'],
                $stats['skipped'] ? " {$stats['skipped']} catatan yang sudah ada dilewati." : '',
            ));
    }

    /** Tanggal akhir rentang; kosong = satu hari. Dibatasi MAX_DAYS hari. */
    private function dateTo(CarbonImmutable $from, ?string $value): CarbonImmutable
    {
        $to = $value ? $this->date($value) : $from;

        if ($to->lessThan($from)) {
            return $from;
        }

        return $to->min($from->addDays(self::MAX_DAYS - 1));
    }

    /** Mandor + anggota aktif. "none" = pekerja aktif yang belum punya mandor. */
    private function members(string $group): Collection
    {
        if ($group === 'none') {
            return Worker::active()
                ->whereNull('foreman_id')
                ->where('position', '!=', Worker::FOREMAN_POSITION)
                ->orderBy('name')
                ->get();
        }

        $foreman = Worker::foremen()->find($group);
        if (! $foreman) {
            return collect();
        }

        return collect([$foreman])->merge($foreman->members()->active()->orderBy('name')->get());
    }

    private function date(?string $value): CarbonImmutable
    {
        return rescue(fn () => CarbonImmutable::parse($value ?: 'today')->startOfDay(), CarbonImmutable::today(), false);
    }
}
