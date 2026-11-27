<?php

namespace App\Http\Controllers;

use App\Models\Deduction;
use App\Models\Worker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Potongan lainnya (selain kasbon). */
class DeductionController extends Controller
{
    public function index(): View
    {
        return view('deductions.index', [
            'workers' => Worker::active()->orderBy('name')->get(),
            'items' => Deduction::with('worker')->latest('date')->latest('id')->paginate(50),
            'types' => Deduction::query()->distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'worker_id' => ['required', 'exists:workers,id'],
            'type' => ['required', 'string', 'max:100'],
            'amount' => ['required', 'integer', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'worker_id.required' => 'Pilih pekerja.',
            'type.required' => 'Jenis potongan wajib diisi.',
            'amount.required' => 'Jumlah potongan wajib diisi.',
            'amount.min' => 'Jumlah potongan minimal Rp1.',
        ]);

        Deduction::create($data);

        return back()->with('success', 'Potongan disimpan.');
    }

    public function destroy(Deduction $deduction): RedirectResponse
    {
        $deduction->delete();

        return back()->with('success', 'Potongan dihapus.');
    }
}
