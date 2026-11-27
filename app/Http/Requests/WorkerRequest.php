<?php

namespace App\Http\Requests;

use App\Models\Worker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class WorkerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $position = Worker::normalizePosition($this->input('position'));
        $foremanName = trim((string) $this->input('foreman_name'));

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'nik' => trim((string) $this->input('nik')),
            'position' => $position,
            // Mandor tidak punya mandor (sama seperti prototipe).
            'foreman_name' => $position === Worker::FOREMAN_POSITION ? '' : $foremanName,
        ]);
    }

    public function rules(): array
    {
        $worker = $this->route('worker');

        return [
            'name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'string', 'max:32', Rule::unique('workers', 'nik')->ignore($worker)],
            'address' => ['nullable', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:50'],
            'daily_wage' => ['nullable', 'integer', 'min:0'],
            'foreman_name' => ['nullable', 'string', 'max:255'],
            'ot_day_hours_override' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'ot_rate_override' => ['nullable', 'integer', 'min:0'],
            'status' => ['required', Rule::in([Worker::STATUS_ACTIVE, Worker::STATUS_INACTIVE])],
        ];
    }

    /** Kelompok mandor diketik manual: nama harus cocok dengan pekerja berjabatan Mandor. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $name = $this->input('foreman_name');
            if ($name === '' || $validator->errors()->isNotEmpty()) {
                return;
            }

            $foreman = Worker::findForemanByName($name);
            if (! $foreman) {
                $validator->errors()->add('foreman_name', "Mandor \"{$name}\" tidak ditemukan. Daftarkan dulu sebagai pekerja berjabatan Mandor.");
            } elseif ($foreman->is($this->route('worker'))) {
                $validator->errors()->add('foreman_name', 'Pekerja tidak bisa menjadi mandor dirinya sendiri.');
            }
        }];
    }

    /** Data siap simpan: nama mandor diubah menjadi foreman_id. */
    public function workerData(): array
    {
        $data = Arr::except($this->validated(), 'foreman_name');
        $data['foreman_id'] = Worker::findForemanByName($this->input('foreman_name'))?->id;

        return $data;
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama wajib diisi.',
            'nik.required' => 'NIK wajib diisi.',
            'nik.unique' => 'NIK sudah terdaftar.',
            'position.required' => 'Jabatan wajib diisi.',
            'position.max' => 'Jabatan maksimal 50 huruf.',
            'daily_wage.integer' => 'Gaji harian harus berupa angka.',
            'daily_wage.min' => 'Gaji harian tidak boleh minus.',
            'ot_day_hours_override.*' => 'Aturan lembur diisi jam 0–24 (0 = semua lembur per jam).',
            'ot_rate_override.integer' => 'Tarif lembur harus berupa angka.',
            'ot_rate_override.min' => 'Tarif lembur tidak boleh minus.',
        ];
    }
}
