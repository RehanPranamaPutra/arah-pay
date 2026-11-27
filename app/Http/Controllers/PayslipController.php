<?php

namespace App\Http\Controllers;

use App\Models\Worker;
use App\Services\PayrollService;
use App\Support\Month;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Slip gaji per pekerja per bulan (dokumen klien: "dicetak sebagai slip gaji").
 * PDF dibuat lewat cetak browser → "Simpan sebagai PDF", tanpa paket tambahan.
 */
class PayslipController extends Controller
{
    public function __construct(private readonly PayrollService $payroll) {}

    /** Satu pekerja (?worker=) atau semua pekerja yang punya gaji di bulan itu. */
    public function show(Request $request): View
    {
        $month = Month::parse($request->query('month'));

        $workers = $request->filled('worker')
            ? collect([Worker::findOrFail($request->query('worker'))])
            : $this->payroll->forMonth($month)
                ->filter(fn ($i) => $i['days_present'] > 0 || $i['gross'] > 0 || $i['cash_advance'] + $i['deduction'] + $i['carry_in'] > 0)
                ->pluck('worker');

        return view('payroll.slip', [
            'month' => $month,
            'slips' => $workers->map(fn (Worker $w) => $this->payroll->forWorker($w, $month))->values(),
            'single' => $request->filled('worker'),
        ]);
    }
}
