<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Pengaturan umum perhitungan gaji (ditampilkan di halaman Penggajian). */
class SettingController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'general_ot_rate' => ['nullable', 'integer', 'min:0'],
            'general_daily_wage' => ['nullable', 'integer', 'min:0'],
            'six_hour_threshold' => ['sometimes', 'required','numeric', 'min:0', 'max:24'],
            'cap_work_hours' => ['required', 'numeric', 'min:1', 'max:24'],
            'ot_rounding' => ['required', Rule::in(['floor_hour', 'none'])],
            'late_after' => ['nullable', 'date_format:H:i'],
            'cash_advance_carry_over' => ['required', Rule::in(['0', '1'])],
        ], [
            'general_ot_rate.integer' => 'Tarif lembur umum harus berupa angka.',
            'general_daily_wage.integer' => 'Upah harian umum harus berupa angka.',
            'six_hour_threshold.*' => 'Aturan lembur umum diisi jam 0–24 (0 = semua lembur per jam).',
            'cap_work_hours.*' =>'Batas jam kerja dibayar harus 1–24 jam.',
            'late_after.date_format' => 'Format jam harus JJ:MM.',
        ]);

        Setting::put($data);

        return back()->with('success', 'Pengaturan disimpan.');
    }
}
