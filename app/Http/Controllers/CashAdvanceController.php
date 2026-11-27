<?php

namespace App\Http\Controllers;

use App\Models\CashAdvance;
use App\Models\Worker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Kasbon. */
class CashAdvanceController extends Controller
{
    public function index(): View
    {
        return view('cash-advances.index', [
            'workers' => Worker::active()->orderBy('name')->get(),
            'items' => CashAdvance::with('worker')->latest('date')->latest('id')->paginate(50),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'worker_id' => ['required', 'exists:workers,id'],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'worker_id.required' => 'Pilih pekerja.',
            'amount.required' => 'Jumlah kasbon wajib diisi.',
            'amount.min' => 'Jumlah kasbon minimal Rp1.',
        ]);

        CashAdvance::create($data);

        return back()->with('success', 'Kasbon disimpan.');
    }

    public function destroy(CashAdvance $cashAdvance): RedirectResponse
    {
        $cashAdvance->delete();

        return back()->with('success', 'Kasbon dihapus.');
    }
}
