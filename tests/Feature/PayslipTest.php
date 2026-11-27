<?php

use App\Models\Attendance;
use App\Models\CashAdvance;
use App\Models\Setting;
use App\Models\User;
use App\Models\Worker;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    Setting::put(['general_ot_rate' => 25000]);
});

it('shows a payslip with daily details and the net salary', function () {
    $worker = Worker::factory()->create(['name' => 'M. Ali', 'daily_wage' => 170000]);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-01', 'ot_start' => '17:00', 'ot_end' => '20:00']);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-02', 'session2_out' => '16:00']);
    CashAdvance::create(['worker_id' => $worker->id, 'date' => '2024-07-05', 'amount' => 50000]);

    $this->get(route('payroll.slip', ['worker' => $worker->id, 'month' => '2024-07']))
        ->assertOk()
        ->assertSee('SLIP GAJI')
        ->assertSee('Periode Juli 2024')
        ->assertSee('M. Ali')
        ->assertSee('01/07/2024')
        ->assertSee('Rp393.750')   // gaji kotor: 170.000 + 75.000 + 148.750
        ->assertSee('Rp343.750');  // gaji bersih setelah kasbon
});

it('prints all payslips for the month, skipping workers with nothing to pay', function () {
    $paid = Worker::factory()->create(['name' => 'Ada Gaji']);
    Worker::factory()->create(['name' => 'Tanpa Presensi']);
    Attendance::factory()->for($paid)->create(['date' => '2024-07-01']);

    $this->get(route('payroll.slip', ['month' => '2024-07']))
        ->assertOk()
        ->assertSee('Ada Gaji')
        ->assertDontSee('Tanpa Presensi');
});
