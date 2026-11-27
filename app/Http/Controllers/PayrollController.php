<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\PayrollCalculator;
use App\Services\PayrollService;
use App\Support\Month;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PayrollController extends Controller
{
    /** Kolom rupiah di ekspor (indeks mulai 0). */
    private const MONEY_COLUMNS = [7, 10, 11, 12, 13, 14, 15, 16];

    public function __construct(private readonly PayrollService $payroll) {}

    public function index(Request $request): View
    {
        $month = Month::parse($request->query('month'));
        $items = $this->payroll->forMonth($month);

        return view('payroll.index', [
            'month' => $month,
            'items' => $items,
            'settings' => Setting::values(),
            'warnings' => $items->flatMap(fn ($i) => collect($i['warnings'])->map(fn ($w) => $i['worker']->name.': '.$w)),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $month = Month::parse($request->query('month'));

        return Spreadsheet::csv('Laporan_Gaji_'.Month::key($month).'.csv', $this->rows($month));
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $month = Month::parse($request->query('month'));

        return Spreadsheet::xlsx(
            'Laporan_Gaji_'.Month::key($month).'.xlsx',
            'PENGGAJIAN PERIODE '.Str::upper(Month::label($month)),
            $this->rows($month),
            self::MONEY_COLUMNS,
        );
    }

    private function rows(CarbonImmutable $month): array
    {
        $rows = [['Kelompok Mandor', 'Nama', 'NIK', 'Jabatan', 'Hari Hadir', 'Jam Kerja', 'Total Hari', 'Gaji Kerja', 'Jam Lembur', 'Aturan Lembur', 'Tarif Lembur', 'Upah Lembur', 'Gaji Kotor', 'Kasbon', 'Sisa Kasbon Bulan Lalu', 'Potongan Lain', 'Gaji Bersih', 'Peringatan']];
        $items = $this->payroll->forMonth($month);

        foreach ($items as $i) {
            $w = $i['worker'];
            $rows[] = [
                $w->groupLabel(), $w->name, $w->nik, $w->position,
                $i['days_present'], $i['work_hours'], $i['paid_days'], $i['work_pay'],
                $i['ot_hours'], PayrollCalculator::otRuleLabel($i['rates']['ot_day_hours']), $i['rates']['ot_rate'], $i['ot_pay'],
                $i['gross'], $i['cash_advance'], $i['carry_in'], $i['deduction'], $i['net'],
                implode('; ', $i['warnings']),
            ];
        }

        $sum = fn (string $key) => $items->sum($key);
        $rows[] = ['TOTAL', '', '', '', $sum('days_present'), $sum('work_hours'), $sum('paid_days'), $sum('work_pay'), $sum('ot_hours'), '', '', $sum('ot_pay'), $sum('gross'), $sum('cash_advance'), $sum('carry_in'), $sum('deduction'), $sum('net'), ''];

        return $rows;
    }
}
