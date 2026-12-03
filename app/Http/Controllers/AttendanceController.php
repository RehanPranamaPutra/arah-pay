<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceRequest;
use App\Models\Attendance;
use App\Models\Setting;
use App\Models\Worker;
use App\Services\AttendanceImport;
use App\Services\PayrollService;
use App\Services\PeriodRecap;
use App\Services\WorkReport;
use App\Support\Format;
use App\Support\Month;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class AttendanceController extends Controller
{
    public function __construct(private readonly PayrollService $payroll) {}

    public function index(Request $request): View
    {
        return $this->page($request);
    }

    public function edit(Request $request, Attendance $attendance): View
    {
        return $this->page($request, $attendance);
    }

    private function page(Request $request, ?Attendance $editing = null): View
    {
        $month = Month::parse($request->query('month') ?? $editing?->date->format('Y-m'));
        $search = trim((string) $request->query('q'));

        $attendances = $this->monthQuery($month)
            ->when($search !== '', fn ($q) => $q->whereHas('worker', fn ($q) => $q->where('name', 'like', "%{$search}%")))
            ->get();

        $calc = $this->payroll->calculator();

        return view('attendances.index', [
            'month' => $month,
            'search' => $search,
            'editing' => $editing,
            'workers' => Worker::active()->orWhere('id', $editing?->worker_id)->orderBy('name')->get(),
            'capHours' => (float) Setting::get('cap_work_hours'),
            'otRounding' => (string) Setting::get('ot_rounding'),
            'rows' => $attendances->map(fn (Attendance $a) => [
                'attendance' => $a,
                'result' => $calc->calculateDay($a->toCalculatorInput(), $calc->ratesFor($a->worker)),
            ]),
        ]);
    }

    public function store(AttendanceRequest $request): RedirectResponse
    {
        if ($request->isRange()) {
            return $this->storeRange($request);
        }

        $attendance = Attendance::create($this->payload($request));

        return redirect()
            ->route('attendances.index', ['month' => $attendance->date->format('Y-m')])
            ->with('success', 'Presensi disimpan.');
    }

    public function update(AttendanceRequest $request, Attendance $attendance): RedirectResponse
    {
        $attendance->update($this->payload($request));

        return redirect()
            ->route('attendances.index', ['month' => $attendance->date->format('Y-m')])
            ->with('success', 'Perubahan presensi disimpan.');
    }

    public function destroy(Attendance $attendance): RedirectResponse
    {
        $attendance->delete();

        return back()->with('success', 'Catatan presensi dihapus.');
    }

    public function export(Request $request): StreamedResponse
    {
        $month = Month::parse($request->query('month'));
        $calc = $this->payroll->calculator();

        $rows = [['Tanggal', 'Nama', 'NIK', 'Jabatan', 'Sesi I Masuk', 'Sesi I Keluar', 'Sesi II Masuk', 'Sesi II Keluar', 'Jam Kerja', 'Mulai Lembur', 'Selesai Lembur', 'Jam Lembur', 'Status', 'Terlambat', 'Keterangan', 'Catatan']];

        foreach ($this->monthQuery($month)->reorder('date')->get() as $a) {
            $r = $calc->calculateDay($a->toCalculatorInput(), $calc->ratesFor($a->worker));
            $rows[] = [
                Format::date($a->date), $a->worker->name, $a->worker->nik, $a->worker->position,
                $a->time('session1_in'), $a->time('session1_out'), $a->time('session2_in'), $a->time('session2_out'),
                Format::number($r['paid_hours'], 2), $a->time('ot_start'), $a->time('ot_end'), Format::number($r['ot_hours'], 2),
                $a->statusLabel(), $a->is_late ? 'Ya' : '', $a->work_location, $a->note,
            ];
        }

        return Spreadsheet::csv('Presensi_'.Month::key($month).'.csv', $rows);
    }

    /** Tabel presensi harian bertotal, dikelompokkan per mandor. */
    public function daily(Request $request): View
    {
        $date = rescue(fn () => CarbonImmutable::parse($request->query('date', 'today')), CarbonImmutable::today(), false);

        return view('attendances.daily', ['date' => $date] + $this->payroll->forDate($date));
    }

    /** Rekap satu periode: pekerja × tanggal, total kanan dan bawah. */
    public function recap(Request $request, PeriodRecap $recap): View
    {
        return view('attendances.recap', ['recap' => $recap->build(Month::parse($request->query('month')))]);
    }

    public function recapExcel(Request $request, PeriodRecap $recap): StreamedResponse|RedirectResponse
    {
        try {
            return $recap->excel($recap->build(Month::parse($request->query('month'))));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['excel' => $e->getMessage()]);
        }
    }

    /** Laporan Kerja per pekerja per bulan (format Excel klien). */
    public function workReport(Request $request, WorkReport $report): View
    {
        $month = Month::parse($request->query('month'));
        $worker = Worker::find($request->query('worker'));

        return view('attendances.work-report', [
            'month' => $month,
            'worker' => $worker,
            'workers' => Worker::orderBy('name')->get(),
            'report' => $worker ? $report->build($worker, $month) : null,
        ]);
    }

    public function workReportExcel(Request $request, WorkReport $report): StreamedResponse|RedirectResponse
    {
        $worker = Worker::findOrFail($request->query('worker'));

        try {
            return $report->excel($report->build($worker, Month::parse($request->query('month'))));
        } catch (\RuntimeException $e) {
            return back()->withErrors(['excel' => $e->getMessage()]);
        }
    }

    // --- Impor dari file gaji klien (lembar LAPORAN KERJA per pekerja): pratinjau dulu, lalu simpan ---

    public function importUpload(Request $request, AttendanceImport $import): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:xlsx,xls'],
        ], [
            'file.required' => 'Pilih file Excel.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.mimes' => 'Pilih file XLSX atau XLS.',
        ]);

        // Workbook klien berisi 100+ lembar; beri waktu lebih dari bawaan 30 detik.
        @set_time_limit(180);

        try {
            $parsed = $import->parse($request->file('file')->getRealPath());
        } catch (Throwable $e) {
            return back()->withErrors(['file' => 'Impor gagal: '.$e->getMessage()]);
        }

        $request->session()->put('attendance_import', $parsed);

        return redirect()->route('attendances.import.show');
    }

    public function importShow(Request $request): View|RedirectResponse
    {
        $parsed = $request->session()->get('attendance_import');

        return $parsed
            ? view('attendances.import', ['parsed' => $parsed])
            : redirect()->route('attendances.index');
    }

    public function importConfirm(Request $request, AttendanceImport $import): RedirectResponse
    {
        $parsed = $request->session()->pull('attendance_import');

        if (! $parsed) {
            return redirect()->route('attendances.index');
        }

        $stats = $import->apply($parsed['rows']);
        $month = substr(collect($parsed['rows'])->max('date'), 0, 7);

        return redirect()->route('attendances.index', ['month' => $month])->with('success', sprintf(
            'Impor presensi selesai. Baru: %d · Ditimpa: %d · Pekerja: %d · Nama tidak terdaftar: %d',
            $stats['added'], $stats['updated'], $parsed['workers'], count($parsed['unknown']),
        ));
    }

    public function importCancel(Request $request): RedirectResponse
    {
        $request->session()->forget('attendance_import');

        return redirect()->route('attendances.index');
    }

    private function monthQuery(CarbonImmutable $month)
    {
        return Attendance::with('worker.foreman')
            ->whereBetween('date', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->orderBy('worker_id');
    }

    /**
     * Satu input untuk rentang tanggal (misal 1/7–15/7): satu catatan per hari dengan jam yang sama.
     * Gaji tetap dihitung per hari lalu dijumlah per bulan. Tanggal yang sudah terisi tidak ditimpa.
     */
    private function storeRange(AttendanceRequest $request): RedirectResponse
    {
        $data = $this->payload($request);
        $from = CarbonImmutable::parse($data['date']);
        $to = CarbonImmutable::parse($request->validated('date_to'));
        $skipSunday = $request->boolean('skip_sunday');

        $dates = collect(CarbonPeriod::create($from, $to))
            ->reject(fn ($day) => $skipSunday && $day->isSunday())
            ->map(fn ($day) => $day->toDateString());

        $existing = Attendance::where('worker_id', $data['worker_id'])
            ->whereIn('date', $dates)
            ->pluck('date')
            ->map(fn ($date) => $date->toDateString());

        $new = $dates->diff($existing);

        DB::transaction(function () use ($new, $data) {
            foreach ($new as $day) {
                Attendance::create(['date' => $day] + $data);
            }
        });

        $worker = Worker::find($data['worker_id']);
        $message = sprintf('Presensi %s %s–%s disimpan: %d hari.', $worker->name, $from->format('d/m/Y'), $to->format('d/m/Y'), $new->count());
        if ($existing->isNotEmpty()) {
            $message .= ' Dilewati karena sudah ada: '.$existing->map(fn ($d) => Format::date($d))->implode(', ').'.';
        }

        return redirect()
            ->route('attendances.index', ['month' => $from->format('Y-m')])
            ->with('success', $message);
    }

    private function payload(AttendanceRequest $request): array
    {
        $data = Arr::except($request->validated(), 'date_to');
        $data['is_late'] = Attendance::detectLate($data);

        return $data;
    }
}
