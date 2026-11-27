<?php

namespace App\Http\Controllers;

use App\Services\PayrollService;
use App\Support\Month;
use App\Support\Spreadsheet;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Laporan gaji per kelompok mandor. */
class ReportController extends Controller
{
    public function __construct(private readonly PayrollService $payroll) {}

    public function index(Request $request): View
    {
        $month = Month::parse($request->query('month'));
        $items = $this->payroll->forMonth($month);

        return view('reports.index', [
            'month' => $month,
            'items' => $items,
            'groups' => $this->groups($items),
            'totals' => $this->totals($items),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $month = Month::parse($request->query('month'));

        return Spreadsheet::csv('Laporan_Gaji_per_Mandor_'.Month::key($month).'.csv', $this->rows($month));
    }

    public function exportExcel(Request $request): StreamedResponse
    {
        $month = Month::parse($request->query('month'));

        return Spreadsheet::xlsx(
            'Laporan_Gaji_per_Mandor_'.Month::key($month).'.xlsx',
            'LAPORAN GAJI PER KELOMPOK MANDOR — PERIODE '.Str::upper(Month::label($month)),
            $this->rows($month),
            [6, 7, 8],
        );
    }

    private function rows(CarbonImmutable $month): array
    {
        $items = $this->payroll->forMonth($month);
        $rows = [['Kelompok Mandor', 'Nama', 'NIK', 'Jabatan', 'Hari Hadir', 'Jam Lembur', 'Gaji Kotor', 'Potongan', 'Gaji Bersih']];

        foreach ($this->groups($items) as $group) {
            foreach ($group['rows'] as $i) {
                $w = $i['worker'];
                $rows[] = [$group['label'], $w->name, $w->nik, $w->position, $i['days_present'], $i['ot_hours'], $i['gross'], $i['cash_advance'] + $i['carry_in'] + $i['deduction'], $i['net']];
            }
            $t = $group['totals'];
            $rows[] = ['TOTAL KELOMPOK '.$group['label'], '', '', '', '', '', $t['gross'], $t['cash_advance'] + $t['deduction'], $t['net']];
        }

        $t = $this->totals($items);
        $rows[] = ['TOTAL', '', '', '', '', '', $t['gross'], $t['cash_advance'] + $t['deduction'], $t['net']];

        return $rows;
    }

    private function groups(Collection $items): Collection
    {
        return $this->payroll->group($items, fn ($i) => $i['worker'])
            ->map(fn ($g) => $g + ['totals' => $this->totals($g['rows'])]);
    }

    private function totals(Collection $items): array
    {
        return [
            'gross' => $items->sum('gross'),
            'cash_advance' => $items->sum('cash_advance') + $items->sum('carry_in'),
            'deduction' => $items->sum('deduction'),
            'net' => $items->sum('net'),
        ];
    }
}
