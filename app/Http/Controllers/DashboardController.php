<?php

namespace App\Http\Controllers;

use App\Models\Worker;
use App\Services\PayrollService;
use App\Support\Month;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, PayrollService $payroll): View
    {
        $monthStart = Month::parse($request->query('month'));
        $month = Month::key($monthStart);

        $activeWorkers = Worker::active()->count();
        $items = $payroll->forMonth($monthStart);

        $gross = $items->sum('gross');
        $cashAdvance = $items->sum('cash_advance') + $items->sum('carry_in');
        $deduction = $items->sum('deduction');
        $net = $items->sum('net');
        $totalDeduction = $cashAdvance + $deduction;

        // Persentase untuk donut dan grafik, sama seperti prototipe.
        $netPct = $gross > 0 ? min(100, $net / $gross * 100) : 0;
        $kasPct = $gross > 0 ? min(100, ($net + $cashAdvance) / $gross * 100) : 0;
        $max = max($gross, $totalDeduction, $net, 1);

        return view('dashboard.index', [
            'month' => $month,
            'activeWorkers' => $activeWorkers,
            'gross' => $gross,
            'cashAdvance' => $cashAdvance,
            'deduction' => $deduction,
            'totalDeduction' => $totalDeduction,
            'net' => $net,
            'netPct' => $netPct,
            'kasPct' => $kasPct,
            'bars' => [
                ['label' => 'Pendapatan', 'value' => $gross, 'class' => ''],
                ['label' => 'Potongan', 'value' => $totalDeduction, 'class' => 'orange'],
                ['label' => 'Gaji Bersih', 'value' => $net, 'class' => ''],
            ],
            'max' => $max,
            'topPay' => $items->sortByDesc('net')->take(6),
            'monthLabel' => Month::label($monthStart),
        ]);
    }
}
