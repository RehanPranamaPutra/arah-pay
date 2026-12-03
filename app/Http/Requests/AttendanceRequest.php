<?php

namespace App\Http\Requests;

use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class AttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalize($this->all()));
    }

    /** Rentang terpanjang sekali input (permintaan klien: misal 1/7–15/7 sekaligus). */
    public const MAX_RANGE_DAYS = 31;

    /** Input baru dengan "Sampai tanggal" setelah tanggal mulai. */
    public function isRange(): bool
    {
        return ! $this->route('attendance')
            && filled($this->input('date_to'))
            && $this->input('date_to') !== $this->input('date');
    }

    public function rules(): array
    {
        $unique = Rule::unique('attendances')
            ->where(fn ($q) => $q->whereDate('date', $this->input('date')))
            ->ignore($this->route('attendance'));

        return [
            // Rentang: tanggal yang sudah terisi dilewati saat simpan, jadi tidak perlu cek unik.
            'worker_id' => ['required', 'exists:workers,id', ...($this->isRange() ? [] : [$unique])],
            'date' => ['required', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date'],
        ] + self::rowRules();
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => self::checkHours($validator, $this->all()),
            function (Validator $validator) {
                if ($this->isRange() && $validator->errors()->isEmpty()
                    && Carbon::parse($this->input('date'))->diffInDays(Carbon::parse($this->input('date_to'))) >= self::MAX_RANGE_DAYS) {
                    $validator->errors()->add('date_to', 'Rentang tanggal maksimal '.self::MAX_RANGE_DAYS.' hari.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'worker_id.required' => 'Pilih pekerja.',
            'worker_id.unique' => 'Presensi pekerja pada tanggal ini sudah ada. Edit catatan yang sudah ada.',
            'date.required' => 'Tanggal wajib diisi.',
            'date_to.after_or_equal' => 'Sampai tanggal harus sama atau setelah tanggal mulai.',
        ] + self::rowMessages();
    }

    // --- Dipakai juga oleh input massal per kelompok mandor ---

    /** Rapikan jam (HH:MM) dan kosongkan jam untuk status selain Hadir. */
    public static function normalize(array $input): array
    {
        $data = [];
        foreach (Attendance::TIME_FIELDS as $field) {
            $value = $input[$field] ?? null;
            // Input type="time" bisa mengirim detik; simpan cukup HH:MM.
            $data[$field] = $value ? substr((string) $value, 0, 5) : null;
        }

        // Selain Hadir tidak dibayar: jam sesi dan lembur dikosongkan.
        if (($input['status'] ?? null) !== Attendance::STATUS_PRESENT) {
            $data = array_fill_keys(Attendance::TIME_FIELDS, null);
        }

        return $data;
    }

    /** Aturan untuk satu baris presensi (tanpa pekerja dan tanggal). */
    public static function rowRules(string $prefix = ''): array
    {
        $time = ['nullable', 'date_format:H:i'];
        $p = fn (string $field) => $prefix.$field;

        return [
            $p('status') => ['required', Rule::in(array_keys(Attendance::STATUSES))],
            $p('session1_in') => [...$time, 'required_with:'.$p('session1_out')],
            $p('session1_out') => [...$time, 'required_with:'.$p('session1_in')],
            $p('session2_in') => [...$time, 'required_with:'.$p('session2_out')],
            $p('session2_out') => [...$time, 'required_with:'.$p('session2_in')],
            $p('ot_start') => [...$time, 'required_with:'.$p('ot_end')],
            $p('ot_end') => [...$time, 'required_with:'.$p('ot_start')],
            $p('work_location') => ['nullable', 'string', 'max:255'],
            $p('note') => ['nullable', 'string', 'max:255'],
        ];
    }

    public static function rowMessages(): array
    {
        return [
            '*.date_format' => 'Format jam harus JJ:MM.',
            '*.session1_in.required_with' => 'Isi jam masuk dan keluar Sesi I.',
            '*.session1_out.required_with' => 'Isi jam masuk dan keluar Sesi I.',
            'session1_in.required_with' => 'Isi jam masuk dan keluar Sesi I.',
            'session1_out.required_with' => 'Isi jam masuk dan keluar Sesi I.',
            'session2_in.required_with' => 'Isi jam masuk dan keluar Sesi II.',
            'session2_out.required_with' => 'Isi jam masuk dan keluar Sesi II.',
            'ot_start.required_with' => 'Isi kedua waktu lembur atau kosongkan keduanya.',
            'ot_end.required_with' => 'Isi kedua waktu lembur atau kosongkan keduanya.',
        ];
    }

    /** Status Hadir wajib punya jam sesi atau lembur. */
    public static function checkHours(Validator $validator, array $row, string $prefix = '', string $label = ''): void
    {
        $filled = fn (string $field) => filled($row[$field] ?? null);

        if (($row['status'] ?? null) === Attendance::STATUS_PRESENT
            && ! $filled('session1_in') && ! $filled('session2_in') && ! $filled('ot_start')) {
            $validator->errors()->add($prefix.'session1_in', trim($label.' Isi jam Sesi I atau Sesi II.'));
        }
    }
}
