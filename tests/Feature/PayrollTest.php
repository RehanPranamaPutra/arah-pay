<?php

use App\Models\Attendance;
use App\Models\CashAdvance;
use App\Models\Deduction;
use App\Models\Setting;
use App\Models\User;
use App\Models\Worker;
use App\Services\PayrollService;
use App\Support\Month;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    Setting::put(['general_ot_rate' => 25000]);
});

function payrollFor(Worker $worker, string $month = '2024-07'): array
{
    return app(PayrollService::class)->forMonth(Month::parse($month))->firstWhere('worker.id', $worker->id);
}

it('calculates the month from attendance, overtime, cash advance and deductions', function () {
    $worker = Worker::factory()->create(['daily_wage' => 170000]);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-01']);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-02', 'ot_start' => '17:00', 'ot_end' => '00:00']);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-03', 'status' => 'izin', 'session1_in' => null, 'session1_out' => null, 'session2_in' => null, 'session2_out' => null]);
    CashAdvance::create(['worker_id' => $worker->id, 'date' => '2024-07-10', 'amount' => 100000]);
    Deduction::create(['worker_id' => $worker->id, 'date' => '2024-07-31', 'type' => 'Alat', 'amount' => 15000]);

    $p = payrollFor($worker);

    expect($p['days_present'])->toBe(2)
        ->and($p['work_pay'])->toBe(340000)
        ->and($p['ot_pay'])->toBe(195000)
        ->and($p['gross'])->toBe(535000)
        ->and($p['net'])->toBe(535000 - 100000 - 15000);
});

it('applies the foreman group wage and overtime rules to members without their own values', function () {
    $foreman = Worker::factory()->foreman(['group_daily_wage' => 200000, 'group_ot_rate' => 40000, 'group_ot_day_hours' => 0])->create();
    $member = Worker::factory()->create(['daily_wage' => null, 'foreman_id' => $foreman->id]);
    $special = Worker::factory()->create(['daily_wage' => 150000, 'foreman_id' => $foreman->id]);

    foreach ([$member, $special] as $w) {
        Attendance::factory()->for($w)->create(['date' => '2024-07-01', 'ot_start' => '17:00', 'ot_end' => '23:00']);
    }

    expect(payrollFor($member))->work_pay->toBe(200000)->ot_pay->toBe(240000)
        ->and(payrollFor($special))->work_pay->toBe(150000)->ot_pay->toBe(240000);
});

it('warns when overtime has no rate anywhere', function () {
    Setting::put(['general_ot_rate' => null]);
    $worker = Worker::factory()->create(['name' => 'Tanpa Tarif']);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-01', 'ot_start' => '17:00', 'ot_end' => '19:00']);

    $this->get(route('payroll.index', ['month' => '2024-07']))
        ->assertOk()
        ->assertSee('Tanpa Tarif: Tarif lembur belum diisi');
});

it('carries a cash advance larger than the salary into next month', function () {
    $worker = Worker::factory()->create(['daily_wage' => 170000]);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-01']);
    CashAdvance::create(['worker_id' => $worker->id, 'date' => '2024-07-05', 'amount' => 200000]);
    Attendance::factory()->for($worker)->create(['date' => '2024-08-01']);

    expect(payrollFor($worker, '2024-07'))->net->toBe(0)->carry_out->toBe(30000)
        ->and(payrollFor($worker, '2024-08'))->carry_in->toBe(30000)->net->toBe(140000);
});

it('includes inactive workers who still have attendance in the month', function () {
    $worker = Worker::factory()->create(['status' => Worker::STATUS_INACTIVE]);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-01']);

    expect(payrollFor($worker))->not->toBeNull();
});

it('renders payroll, report, dashboard and CSV exports', function () {
    $foreman = Worker::factory()->foreman()->create(['name' => 'Pak Mandor']);
    $worker = Worker::factory()->create(['foreman_id' => $foreman->id]);
    Attendance::factory()->for($worker)->create(['date' => '2024-07-01']);

    $this->get(route('payroll.index', ['month' => '2024-07']))->assertOk()->assertSee('Rp170.000');
    $this->get(route('reports.index', ['month' => '2024-07']))->assertOk()->assertSee('Kelompok Mandor: Pak Mandor')->assertSee('TOTAL KELOMPOK');
    $this->get(route('dashboard', ['month' => '2024-07']))->assertOk()->assertSee('Rp170.000');
    $this->get(route('payroll.export', ['month' => '2024-07']))->assertOk()->assertDownload('Laporan_Gaji_2024-07.csv');
    $this->get(route('reports.export', ['month' => '2024-07']))->assertOk();
    $this->get(route('attendances.export', ['month' => '2024-07']))->assertOk();
});

it('saves general settings', function () {
    $this->put(route('settings.update'), [
        'general_ot_rate' => 30000, 'general_daily_wage' => 160000, 'cap_work_hours' => 9,
        'ot_rounding' => 'none', 'late_after' => '07:00', 'cash_advance_carry_over' => '0',
    ])->assertSessionHasNoErrors();

    Setting::flushCache();
    expect(Setting::get('cap_work_hours'))->toBe('9')
        ->and(Setting::get('ot_rounding'))->toBe('none');
});

it('records cash advances and deductions', function () {
    $worker = Worker::factory()->create();

    $this->post(route('cash-advances.store'), ['date' => '2024-07-01', 'worker_id' => $worker->id, 'amount' => 50000])->assertSessionHasNoErrors();
    $this->post(route('deductions.store'), ['date' => '2024-07-01', 'worker_id' => $worker->id, 'type' => 'Alat', 'amount' => 10000])->assertSessionHasNoErrors();

    $this->get(route('cash-advances.index'))->assertOk()->assertSee('Rp50.000');
    $this->get(route('deductions.index'))->assertOk()->assertSee('Rp10.000');
});
