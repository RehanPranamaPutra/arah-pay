<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\Attendance;
use App\Models\Worker;
use Carbon\CarbonImmutable;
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

    public function show(Request $request): View
    {
        $date = $this->date($request->query('date'));
        $group = (string) $request->query('foreman');
        $members = $group !== '' ? $this->members($group) : collect();

        $existing = Attendance::whereIn('worker_id', $members->pluck('id'))
            ->whereDate('date', $date->toDateString())
            ->get()
            ->keyBy('worker_id');

        return view('attendances.bulk', [
            'date' => $date,
            'group' => $group,
            'foremen' => Worker::foremen()->active()->orderBy('name')->get(),
            'rows' => $members->map(function (Worker $worker) use ($existing) {
                $a = $existing->get($worker->id);

                $values = $a ? [
                    'status' => $a->status,
                    'session1_in' => $a->time('session1_in'), 'session1_out' => $a->time('session1_out'),
                    'session2_in' => $a->time('session2_in'), 'session2_out' => $a->time('session2_out'),
                    'ot_start' => $a->time('ot_start'), 'ot_end' => $a->time('ot_end'),
                    'work_location' => $a->work_location, 'note' => $a->note,
                ] : self::DEFAULTS;

                return ['worker' => $worker, 'values' => $values, 'exists' => (bool) $a];
            }),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'date' => ['required', 'date'],
            'foreman' => ['required'],
            'rows' => ['array'],
        ]);

        $date = $this->date($request->input('date'));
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

        DB::transaction(function () use ($payloads, $date) {
            foreach ($payloads as $workerId => $data) {
                Attendance::updateOrCreate(['worker_id' => $workerId, 'date' => $date->toDateString()], $data);
            }
        });

        return redirect()
            ->route('attendances.daily', ['date' => $date->toDateString()])
            ->with('success', 'Presensi '.count($payloads).' pekerja disimpan.');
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
