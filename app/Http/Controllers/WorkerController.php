<?php

namespace App\Http\Controllers;

use App\Http\Requests\WorkerRequest;
use App\Models\Setting;
use App\Models\Worker;
use App\Services\WorkerImport;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class WorkerController extends Controller
{
    public function index(Request $request): View
    {
        return $this->page($request);
    }

    public function edit(Request $request, Worker $worker): View
    {
        return $this->page($request, $worker);
    }

    private function page(Request $request, ?Worker $editing = null): View
    {
        $search = trim((string) $request->query('q'));

        $workers = Worker::with('foreman')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', "%{$search}%")
                ->orWhere('nik', 'like', "%{$search}%")
                ->orWhere('address', 'like', "%{$search}%")))
            ->orderBy('name')
            ->get();

        return view('workers.index', [
            'workers' => $workers,
            'total' => Worker::count(),
            'search' => $search,
            'editing' => $editing,
            'foremen' => Worker::foremen()->withCount('members')->orderBy('name')->get(),
            'positions' => Worker::positionSuggestions(),
            'generalOtDayHours' => (float) Setting::get('six_hour_threshold'),
        ]);
    }

    public function store(WorkerRequest $request): RedirectResponse
    {
        Worker::create($request->workerData());

        return redirect()->route('workers.index')->with('success', 'Data pekerja disimpan.');
    }

    public function update(WorkerRequest $request, Worker $worker): RedirectResponse
    {
        DB::transaction(function () use ($request, $worker) {
            $wasForeman = $worker->isForeman();
            $worker->update($request->workerData());

            // Bukan mandor lagi: lepaskan anggotanya supaya tidak menunjuk ke non-mandor.
            if ($wasForeman && ! $worker->isForeman()) {
                $worker->members()->update(['foreman_id' => null]);
            }
        });

        return redirect()->route('workers.index')->with('success', 'Perubahan data pekerja disimpan.');
    }

    public function destroy(Worker $worker): RedirectResponse
    {
        // Pekerja yang sudah punya presensi/kasbon/potongan tidak dihapus, cukup dinonaktifkan.
        if ($worker->hasRecords()) {
            $worker->update(['status' => Worker::STATUS_INACTIVE]);

            return back()->with('success', "{$worker->name} sudah punya data presensi/kasbon/potongan, jadi dinonaktifkan (tidak dihapus).");
        }

        $worker->delete();

        return back()->with('success', "{$worker->name} dihapus.");
    }

    /** Aturan lembur dan upah bawaan kelompok mandor. */
    public function updateGroupRule(Request $request, Worker $worker): RedirectResponse
    {
        abort_unless($worker->isForeman(), 404);

        $data = $request->validate([
            'group_ot_day_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'group_ot_rate' => ['nullable', 'integer', 'min:0'],
            'group_daily_wage' => ['nullable', 'integer', 'min:0'],
        ], [
            'group_ot_day_hours.*' => 'Aturan lembur diisi jam 0–24 (0 = semua lembur per jam).',
            'group_ot_rate.integer' => 'Tarif lembur harus berupa angka.',
            'group_daily_wage.integer' => 'Upah harian harus berupa angka.',
            '*.min' => 'Nilai tidak boleh minus.',
        ]);

        $worker->update($data);

        return back()->with('success', "Aturan kelompok {$worker->name} disimpan.");
    }

    // --- Impor Excel (pratinjau dulu, lalu simpan) ---

    public function importUpload(Request $request, WorkerImport $import): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:10240', 'mimes:xlsx,xls,csv,txt'],
        ], [
            'file.required' => 'Pilih file Excel atau CSV.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.mimes' => 'Pilih file XLSX, XLS, atau CSV.',
        ]);

        try {
            $file = $request->file('file');
            $parsed = $import->parse($file->getRealPath(), $file->getClientOriginalExtension());
        } catch (Throwable $e) {
            return back()->withErrors(['file' => 'Impor gagal: '.$e->getMessage()]);
        }

        $request->session()->put('worker_import', $parsed);

        return redirect()->route('workers.import.show');
    }

    public function importShow(Request $request): View|RedirectResponse
    {
        $parsed = $request->session()->get('worker_import');

        if (! $parsed) {
            return redirect()->route('workers.index');
        }

        return view('workers.import', ['parsed' => $parsed]);
    }

    public function importConfirm(Request $request, WorkerImport $import): RedirectResponse
    {
        $parsed = $request->session()->pull('worker_import');

        if (! $parsed) {
            return redirect()->route('workers.index');
        }

        $stats = $import->apply($parsed['rows']);

        return redirect()->route('workers.index')->with('success', sprintf(
            'Impor selesai. Baru: %d · Diperbarui: %d · Dilewati: %d · Anggota tertaut: %d · Nama mandor tidak cocok: %d',
            $stats['added'], $stats['updated'], $parsed['skipped'], $stats['linked'], $stats['unlinked'],
        ));
    }

    public function importCancel(Request $request): RedirectResponse
    {
        $request->session()->forget('worker_import');

        return redirect()->route('workers.index');
    }

    public function template(WorkerImport $import): StreamedResponse
    {
        return $import->template();
    }
}
