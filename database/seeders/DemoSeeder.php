<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\CashAdvance;
use App\Models\Deduction;
use App\Models\Setting;
use App\Models\Worker;
use Carbon\CarbonImmutable;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data contoh supaya aplikasi bisa dicoba tanpa input satu per satu.
 * Semua nama, NIK, dan alamat FIKTIF (bukan data pekerja sungguhan).
 *
 *   php artisan db:seed --class=DemoSeeder
 *
 * Aman dijalankan ulang: pekerja dicocokkan lewat NIK, dan presensi/kasbon/potongan
 * pekerja contoh di rentang tanggal contoh dihapus lalu dibuat ulang.
 * Hasilnya selalu sama (angka acak memakai seed tetap).
 */
class DemoSeeder extends Seeder
{
    private const FROM = '2026-10-01';

    private const TO = '2026-11-24';

    public function run(): void
    {
        mt_srand(20261125);

        DB::transaction(function () {
            Setting::put([
                'general_ot_rate' => 25000,
                'general_daily_wage' => 170000,
            ]);

            $workers = $this->workers();
            $this->clearOldDemoData($workers);
            $this->attendances($workers);
            $this->cashAdvances($workers);
            $this->deductions($workers);
        });

        $this->command?->info('Data contoh dibuat: '.count(self::GROUPS).' kelompok mandor, '
            .Worker::whereIn('nik', $this->allNiks())->count().' pekerja, presensi '
            .CarbonImmutable::parse(self::FROM)->format('d/m/Y').'–'.CarbonImmutable::parse(self::TO)->format('d/m/Y').'.');
    }

    /**
     * Kelompok mandor. Nilai kelompok kosong = ikut pengaturan umum (Rp170.000, lembur Rp25.000/jam).
     * Format anggota: [nama, NIK, alamat, jabatan, upah harian khusus|null].
     */
    private const GROUPS = [
        [
            'foreman' => ['Budi Santoso', '2171011204800003', 'Perum Bida Asri Blok C No. 12, Batam Kota', 185000],
            'group' => ['group_ot_day_hours' => null, 'group_ot_rate' => null, 'group_daily_wage' => null],
            'location' => 'Batam',
            'members' => [
                ['Andi Saputra', '2171020507920001', 'Jl. Raja Haji Fisabilillah No. 8, Batam Center', 'Welder', 190000],
                ['Cecep Hidayat', '2171031809950002', 'Perum Taman Raya Tahap 3 Blok F/21, Batam Kota', 'Helper', null],
                ['Dedi Kurniawan', '2171040303880004', 'Kav. Bukit Kamboja Blok B No. 4, Sagulung', 'Tukang', null],
                ['Fikri Ramadhan', '2171052211990001', 'Jl. Laksamana Bintan No. 17, Sei Panas', 'Elektrik', 180000],
                ['Hendra Wijaya', '2171061506900003', 'Perum Villa Mukakuning Blok A2 No. 9, Sei Beduk', 'Helper', null],
                ['Iwan Setiawan', '2171070809870002', 'Ruli Tanjung Uma RT 03/RW 05, Lubuk Baja', 'Helper', null],
                ['Joko Susilo', '2171081001930005', 'Perum Griya Batu Aji Asri Blok D/7, Batu Aji', 'Tukang', null],
                ['Rizky Pratama', '2171092703010001', 'Perum Cipta Asri Blok H No. 2, Tiban', 'Helper', 160000],
            ],
        ],
        [
            // Kelompok khusus seperti contoh di dokumen klien: semua lembur dihitung per jam.
            'foreman' => ['Eko Prasetyo', '2102011411820002', 'Jl. Pramuka No. 21, Kijang, Bintan Timur', 195000],
            'group' => ['group_ot_day_hours' => 0, 'group_ot_rate' => 30000, 'group_daily_wage' => 180000],
            'location' => 'Bintan',
            'members' => [
                ['Fajar Nugroho', '2102020606940003', 'Jl. Hang Tuah No. 5, Kijang Kota', 'Welder', null],
                ['Gilang Ramadhan', '2102031912970001', 'Desa Gunung Kijang RT 02/RW 01, Gunung Kijang', 'Elektrik', null],
                ['Herman Siregar', '2102042508860002', 'Jl. Bintan Indah No. 30, Kawal', 'Tukang', null],
                ['Imam Syafii', '2102050102910004', 'Perum Kijang Permai Blok B/14, Bintan Timur', 'Helper', 165000],
                ['Lukman Hakim', '2102062008890001', 'Jl. Raya Tanjung Uban KM 6, Bintan Utara', 'Helper', null],
                ['Mulyadi', '2102071204840003', 'Desa Teluk Bakau RT 01/RW 02, Gunung Kijang', 'Tukang', null],
                ['Yusuf Maulana', '2102082811000002', 'Jl. Sultan Mahmud No. 11, Kijang', 'Helper', null],
            ],
        ],
        [
            'foreman' => ['Agus Salim', '2171103007790001', 'Perum Tanjung Piayu Laut Blok E/3, Sei Beduk', 180000],
            'group' => ['group_ot_day_hours' => null, 'group_ot_rate' => 27500, 'group_daily_wage' => 165000],
            'location' => 'Tanjung Uncang',
            'members' => [
                ['Bayu Firmansyah', '2171111703960002', 'Kav. Sei Lekop Blok K No. 8, Sagulung', 'Welder', 185000],
                ['Dimas Aditya', '2171122109980001', 'Perum Puri Legenda Blok C/10, Batam Center', 'Elektrik', null],
                ['Sutrisno', '2171130405830004', 'Ruli Tanjung Uncang RT 05/RW 02, Batu Aji', 'Tukang', null],
                ['Taufik Hidayat', '2171141311920003', 'Perum Marina City Blok D/22, Sekupang', 'Helper', null],
                ['Wahyu Hidayat', '2171152602950001', 'Jl. Brigjen Katamso No. 40, Tanjung Uncang', 'Helper', null],
                ['Zulkifli', '2171160909900002', 'Perum Buana Vista Blok A/5, Sei Panas', 'Helper', null],
            ],
        ],
    ];

    /** Pekerja tanpa mandor. Format: [nama, NIK, alamat, jabatan, upah harian, status]. */
    private const UNGROUPED = [
        ['Siti Rahmawati', '2171174510930002', 'Perum Anggrek Mas 3 Blok B/9, Batam Kota', 'Administrasi', 175000, 'active'],
        ['Rudi Hartono', '2171181707850001', 'Jl. Imam Bonjol No. 3, Nagoya', 'Supervisor', 250000, 'active'],
        ['Slamet Riyadi', '2171192012810003', 'Perum Bukit Raya Blok F/2, Batu Aji', 'Helper', 160000, 'inactive'],
    ];

    /** @return array<string, array{worker: Worker, location: string}> */
    private function workers(): array
    {
        $result = [];

        foreach (self::GROUPS as $group) {
            [$name, $nik, $address, $wage] = $group['foreman'];
            $foreman = Worker::updateOrCreate(['nik' => $nik], [
                'name' => $name, 'address' => $address, 'position' => Worker::FOREMAN_POSITION,
                'daily_wage' => $wage, 'foreman_id' => null, 'status' => Worker::STATUS_ACTIVE,
                'ot_day_hours_override' => null, 'ot_rate_override' => null,
            ] + $group['group']);
            $result[$nik] = ['worker' => $foreman, 'location' => $group['location']];

            foreach ($group['members'] as [$name, $nik, $address, $position, $wage]) {
                $result[$nik] = ['worker' => Worker::updateOrCreate(['nik' => $nik], [
                    'name' => $name, 'address' => $address, 'position' => $position,
                    'daily_wage' => $wage, 'foreman_id' => $foreman->id, 'status' => Worker::STATUS_ACTIVE,
                    'ot_day_hours_override' => null, 'ot_rate_override' => null,
                ]), 'location' => $group['location']];
            }
        }

        foreach (self::UNGROUPED as [$name, $nik, $address, $position, $wage, $status]) {
            $result[$nik] = ['worker' => Worker::updateOrCreate(['nik' => $nik], [
                'name' => $name, 'address' => $address, 'position' => $position,
                'daily_wage' => $wage, 'foreman_id' => null, 'status' => $status,
            ]), 'location' => 'Batam'];
        }

        // Contoh pekerja dengan tarif lembur khusus (mengesampingkan kelompok).
        $result['2171020507920001']['worker']->update(['ot_rate_override' => 30000]);

        return $result;
    }

    private function clearOldDemoData(array $workers): void
    {
        $ids = collect($workers)->pluck('worker.id');

        foreach ([Attendance::class, CashAdvance::class, Deduction::class] as $model) {
            $model::whereIn('worker_id', $ids)->whereBetween('date', [self::FROM, self::TO])->delete();
        }
    }

    /** Senin–Sabtu kerja, Minggu libur. Variasi: terlambat, pulang cepat, izin/sakit/alpa, lembur. */
    private function attendances(array $workers): void
    {
        $days = collect(CarbonPeriod::create(self::FROM, self::TO))
            ->map(fn ($d) => CarbonImmutable::instance($d))
            ->reject(fn ($d) => $d->isSunday());

        foreach ($workers as $nik => ['worker' => $worker, 'location' => $location]) {
            // Pekerja nonaktif hanya punya presensi di bulan Oktober (berhenti akhir Oktober).
            $lastDay = $worker->isActive() ? self::TO : '2026-10-31';

            foreach ($days as $day) {
                if ($day->toDateString() > $lastDay) {
                    break;
                }

                $roll = mt_rand(1, 100);
                $status = match (true) {
                    $roll <= 2 => 'alpa',
                    $roll <= 5 => 'sakit',
                    $roll <= 8 => 'izin',
                    default => 'hadir',
                };

                Attendance::create($status === 'hadir'
                    ? $this->presentDay($worker, $day, $location)
                    : ['worker_id' => $worker->id, 'date' => $day->toDateString(), 'status' => $status,
                        'note' => $status === 'sakit' ? 'Surat dokter' : ($status === 'izin' ? 'Urusan keluarga' : null)]);
            }
        }
    }

    private function presentDay(Worker $worker, CarbonImmutable $day, string $location): array
    {
        $s1In = '08:00';
        $s1Out = '12:00';
        $s2Out = '17:00';
        $note = null;

        // Sesekali pola Excel klien: 07:00–11:00 dan 13:00–18:00 (9 jam).
        if (mt_rand(1, 100) <= 4) {
            [$s1In, $s1Out, $s2Out] = ['07:00', '11:00', '18:00'];
        }

        // Terlambat (ditandai oranye, tetap dibayar sesuai jam sesi).
        if (mt_rand(1, 100) <= 8) {
            $s1In = sprintf('08:%02d', mt_rand(4, 25));
        }

        // Pulang lebih cepat.
        $early = mt_rand(1, 100);
        if ($early <= 8) {
            $s2Out = '16:00';
            $note = 'Pulang lebih awal';
        } elseif ($early <= 10) {
            $s2Out = '14:00';
            $note = 'Izin setengah hari';
        }

        // Lembur: lebih sering di hari kerja biasa, kadang tepat 6 jam atau lewat tengah malam.
        $otStart = $otEnd = null;
        if ($s2Out === '17:00' && mt_rand(1, 100) <= 22) {
            $hours = [2, 2, 3, 3, 3, 4, 4, 5, 6, 6, 7, 8][mt_rand(0, 11)];
            $otStart = mt_rand(1, 100) <= 70 ? '18:00' : '19:00';
            $otEnd = CarbonImmutable::parse($otStart)->addHours($hours)->format('H:i');
        }

        $data = [
            'worker_id' => $worker->id,
            'date' => $day->toDateString(),
            'status' => 'hadir',
            'session1_in' => $s1In,
            'session1_out' => $s1Out,
            'session2_in' => '13:00',
            'session2_out' => $s2Out,
            'ot_start' => $otStart,
            'ot_end' => $otEnd,
            'work_location' => $location,
            'note' => $note,
        ];
        $data['is_late'] = Attendance::detectLate($data);

        return $data;
    }

    private function cashAdvances(array $workers): void
    {
        $items = [
            ['2171031809950002', '2026-10-06', 300000, 'Kebutuhan sekolah anak'],
            ['2171031809950002', '2026-11-05', 250000, null],
            ['2171061506900003', '2026-10-15', 500000, 'Biaya berobat'],
            ['2102020606940003', '2026-10-10', 400000, null],
            ['2102071204840003', '2026-11-03', 350000, 'Pulang kampung'],
            ['2171130405830004', '2026-10-20', 200000, null],
            ['2171141311920003', '2026-11-12', 150000, null],
            // Kasbon besar: melebihi gaji Oktober → sisanya dibawa ke November.
            ['2171192012810003', '2026-10-02', 5000000, 'Renovasi rumah'],
        ];

        foreach ($items as [$nik, $date, $amount, $note]) {
            CashAdvance::create(['worker_id' => $workers[$nik]['worker']->id, 'date' => $date, 'amount' => $amount, 'note' => $note]);
        }
    }

    private function deductions(array $workers): void
    {
        $items = [
            ['2171040303880004', '2026-10-12', 'Alat hilang', 75000, 'Gerinda tangan'],
            ['2171092703010001', '2026-10-01', 'APD', 120000, 'Sepatu safety'],
            ['2102031912970001', '2026-10-01', 'APD', 120000, 'Sepatu safety'],
            ['2102082811000002', '2026-11-02', 'Seragam', 85000, 'Wearpack 1 stel'],
            ['2171152602950001', '2026-11-10', 'Alat hilang', 50000, 'Tang kombinasi'],
            ['2171111703960002', '2026-11-16', 'Kerusakan alat', 150000, 'Kabel las putus'],
        ];

        foreach ($items as [$nik, $date, $type, $amount, $note]) {
            Deduction::create(['worker_id' => $workers[$nik]['worker']->id, 'date' => $date, 'type' => $type, 'amount' => $amount, 'note' => $note]);
        }
    }

    /** @return array<int, string> */
    private function allNiks(): array
    {
        $niks = array_column(self::UNGROUPED, 1);
        foreach (self::GROUPS as $group) {
            $niks[] = $group['foreman'][1];
            array_push($niks, ...array_column($group['members'], 1));
        }

        return $niks;
    }
}
