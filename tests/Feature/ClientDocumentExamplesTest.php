<?php

/*
| Contoh dari dokumen "ArahPay â€” Penjelasan Sistem untuk Konfirmasi Klien" (24/11/2026).
| Angka di sini sudah dilihat klien, jadi sistem wajib menghasilkan angka yang sama persis.
| Upah harian Rp170.000, tarif lembur Rp25.000/jam.
*/

use App\Models\Attendance;
use App\Models\CashAdvance;
use App\Models\Setting;
use App\Models\User;
use App\Models\Worker;
use App\Services\PayrollService;
use App\Support\Month;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    Setting::put(['general_ot_rate' => 25000]);
});

it('matches the one-week example: net Rp1.043.750', function () {
    $worker = Worker::factory()->create(['daily_wage' => 170000]);

    // Masuk penuh 5 hari, 1 hari masuk 7 jam, lembur 3 jam sekali dan 6 jam sekali, kasbon Rp200.000.
    foreach (range(1, 5) as $day) {
        Attendance::factory()->for($worker)->create(['date' => "2026-11-0{$day}"]);
    }
    Attendance::factory()->for($worker)->create(['date' => '2026-11-06', 'session2_out' => '16:00']);
    Attendance::where('date', '2026-11-01')->update(['ot_start' => '17:00', 'ot_end' => '20:00']);
    Attendance::where('date', '2026-11-02')->update(['ot_start' => '17:00', 'ot_end' => '23:00']);
    CashAdvance::create(['worker_id' => $worker->id, 'date' => '2026-11-03', 'amount' => 200000]);

    $p = app(PayrollService::class)->forMonth(Month::parse('2026-11'))->first();

    expect($p['work_pay'])->toBe(998750)
        ->and($p['ot_pay'])->toBe(245000)
        ->and($p['gross'])->toBe(1243750)
        ->and($p['net'])->toBe(1043750);
});

it('matches the daily table example with a regular and a special foreman group', function () {
    $budi = Worker::factory()->foreman()->create(['name' => 'Budi']);
    $eko = Worker::factory()->foreman(['group_ot_day_hours' => 0])->create(['name' => 'Eko']);
    $andi = Worker::factory()->create(['name' => 'Andi', 'foreman_id' => $budi->id]);
    $cecep = Worker::factory()->create(['name' => 'Cecep', 'foreman_id' => $budi->id]);
    $fajar = Worker::factory()->create(['name' => 'Fajar', 'foreman_id' => $eko->id]);

    $date = '2026-11-24';
    Attendance::factory()->for($budi)->create(['date' => $date]);
    Attendance::factory()->for($andi)->create(['date' => $date, 'ot_start' => '17:00', 'ot_end' => '20:00']);
    Attendance::factory()->for($cecep)->create(['date' => $date, 'session2_out' => '16:00']);
    Attendance::factory()->for($eko)->create(['date' => $date, 'ot_start' => '17:00', 'ot_end' => '23:00']);
    Attendance::factory()->for($fajar)->create(['date' => $date, 'ot_start' => '17:00', 'ot_end' => '19:00']);

    $table = app(PayrollService::class)->forDate(Month::parse(null)->setDate(2026, 11, 24));
    [$groupBudi, $groupEko] = $table['groups']->values();

    expect($groupBudi['label'])->toBe('Budi')
        ->and($groupBudi['totals'])->toMatchArray(['present' => 3, 'work_hours' => 23.0, 'ot_hours' => 3.0, 'work_pay' => 488750, 'ot_pay' => 75000, 'total' => 563750])
        ->and($groupEko['label'])->toBe('Eko')
        ->and($groupEko['totals'])->toMatchArray(['present' => 2, 'work_hours' => 16.0, 'ot_hours' => 8.0, 'work_pay' => 340000, 'ot_pay' => 200000, 'total' => 540000])
        ->and($table['total'])->toMatchArray(['present' => 5, 'work_hours' => 39.0, 'ot_hours' => 11.0, 'work_pay' => 828750, 'ot_pay' => 275000, 'total' => 1103750]);

    // Eko: lembur 6 jam di kelompok khusus dibayar per jam (Rp150.000), bukan 1 hari kerja.
    $ekoRow = $groupEko['rows']->firstWhere('worker.name', 'Eko');
    expect($ekoRow['result']['ot_pay'])->toBe(150000);

    $this->get(route('attendances.daily', ['date' => $date]))
        ->assertSee('Rp563.750')
        ->assertSee('Rp540.000')
        ->assertSee('Rp1.103.750');
});
