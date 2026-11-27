<?php

use App\Services\PayrollCalculator;

/*
| Kasus dasar: upah Rp170.000, tarif lembur Rp25.000/jam, aturan lembur 6 jam = 1 hari.
*/

function calculator(array $settings = []): PayrollCalculator
{
    return PayrollCalculator::fromSettings($settings);
}

function rates(array $overrides = []): array
{
    return array_merge(['daily_wage' => 170000, 'ot_rate' => 25000, 'ot_day_hours' => 6.0], $overrides);
}

function day(array $input = []): array
{
    return array_merge([
        'status' => 'hadir',
        'session1_in' => '08:00', 'session1_out' => '12:00',
        'session2_in' => '13:00', 'session2_out' => '17:00',
        'ot_start' => null, 'ot_end' => null,
    ], $input);
}

function overtimeOnly(string $start, string $end): array
{
    return day([
        'session1_in' => null, 'session1_out' => null,
        'session2_in' => null, 'session2_out' => null,
        'ot_start' => $start, 'ot_end' => $end,
    ]);
}

// --- Upah kerja ---

it('pays a full day for 4 + 4 hours', function () {
    $r = calculator()->calculateDay(day(), rates());

    expect($r['work_pay'])->toBe(170000)
        ->and($r['paid_hours'])->toBe(8.0)
        ->and($r['days'])->toBe(1.0);
});

it('pays 7 hours proportionally', function () {
    $r = calculator()->calculateDay(day(['session2_out' => '16:00']), rates());

    expect($r['work_pay'])->toBe(148750);
});

it('pays 4 + 1 hours proportionally', function () {
    $r = calculator()->calculateDay(day(['session2_out' => '14:00']), rates());

    expect($r['work_pay'])->toBe(106250)
        ->and($r['days'])->toBe(0.625);
});

it('does not count the break between sessions', function () {
    $r = calculator()->calculateDay(day(), rates());

    expect($r['work_minutes'])->toBe(480);
});

it('caps work at 8 hours and moves the excess to overtime', function () {
    // Excel klien: 07–11 + 13–18 = 9 jam.
    $r = calculator()->calculateDay(day([
        'session1_in' => '07:00', 'session1_out' => '11:00',
        'session2_in' => '13:00', 'session2_out' => '18:00',
    ]), rates());

    expect($r['work_pay'])->toBe(170000)
        ->and($r['ot_hours'])->toBe(1.0)
        ->and($r['ot_pay'])->toBe(25000);
});

it('can pay the 9th hour as regular work when cap_work_hours is raised', function () {
    $r = calculator(['cap_work_hours' => '9'])->calculateDay(day([
        'session1_in' => '07:00', 'session1_out' => '11:00',
        'session2_in' => '13:00', 'session2_out' => '18:00',
    ]), rates());

    expect($r['work_pay'])->toBe(191250)
        ->and($r['ot_hours'])->toBe(0.0);
});

// --- Lembur ---

it('pays overtime per hour below 6 hours', function () {
    expect(calculator()->calculateDay(overtimeOnly('17:00', '20:00'), rates())['ot_pay'])->toBe(75000);
});

it('pays exactly 6 overtime hours as one daily wage', function () {
    expect(calculator()->calculateDay(overtimeOnly('17:00', '23:00'), rates())['ot_pay'])->toBe(170000);
});

it('pays 7 overtime hours as one daily wage plus 1 hour', function () {
    expect(calculator()->calculateDay(overtimeOnly('17:00', '00:00'), rates())['ot_pay'])->toBe(195000);
});

it('pays 8 overtime hours as one daily wage plus 2 hours', function () {
    $r = calculator()->calculateDay(overtimeOnly('17:00', '01:00'), rates());

    // Revisi klien: 8 jam = 1 hari + 2 jam lembur, bukan 8 × tarif.
    expect($r['ot_pay'])->toBe(220000)
        ->and($r['ot_day_count'])->toBe(1)
        ->and($r['ot_extra_hours'])->toBe(2.0)
        ->and(PayrollCalculator::otHoursLabel($r))->toBe('8 jam (1 hari + 2 jam)');
});

it('uses the manually entered overtime rule hours', function () {
    // Aturan khusus: lembur 5 jam = 1 hari. 7 jam = 1 hari + 2 jam.
    $r = calculator()->calculateDay(overtimeOnly('17:00', '00:00'), rates(['ot_day_hours' => 5.0]));

    expect($r['ot_pay'])->toBe(170000 + 2 * 25000);
});

it('handles overtime past midnight', function () {
    $r = calculator()->calculateDay(overtimeOnly('20:00', '02:00'), rates());

    expect($r['ot_hours'])->toBe(6.0)
        ->and($r['ot_pay'])->toBe(170000);
});

it('pays every overtime hour at the rate when the rule is 0 hours', function () {
    $r = calculator()->calculateDay(overtimeOnly('17:00', '23:00'), rates(['ot_day_hours' => 0.0]));

    expect($r['ot_pay'])->toBe(150000)
        ->and($r['ot_day_count'])->toBe(0);
});

it('rounds leftover overtime minutes down to full hours by default', function () {
    $r = calculator()->calculateDay(overtimeOnly('17:00', '19:40'), rates());

    expect($r['ot_hours'])->toBe(2.0)
        ->and($r['ot_pay'])->toBe(50000);
});

it('can pay exact overtime minutes when rounding is off', function () {
    $r = calculator(['ot_rounding' => 'none'])->calculateDay(overtimeOnly('17:00', '19:30'), rates());

    expect($r['ot_hours'])->toBe(2.5)
        ->and($r['ot_pay'])->toBe(62500);
});

it('adds work pay and overtime pay for the day total', function () {
    $r = calculator()->calculateDay(day(['ot_start' => '17:00', 'ot_end' => '20:00']), rates());

    expect($r['total'])->toBe(245000);
});

// --- Status ---

it('pays nothing for izin, sakit, or alpa', function (string $status) {
    $r = calculator()->calculateDay(day(['status' => $status, 'ot_start' => '17:00', 'ot_end' => '20:00']), rates());

    expect($r['total'])->toBe(0)
        ->and($r['present'])->toBeFalse();
})->with(['izin', 'sakit', 'alpa']);

// --- Peringatan ---

it('warns instead of silently paying Rp0 when the overtime rate is empty', function () {
    $r = calculator()->calculateDay(overtimeOnly('17:00', '20:00'), rates(['ot_rate' => null]));

    expect($r['ot_pay'])->toBe(0)
        ->and($r['warnings'])->toContain('Tarif lembur belum diisi');
});

it('does not need an overtime rate for exactly 6 hours', function () {
    $r = calculator()->calculateDay(overtimeOnly('17:00', '23:00'), rates(['ot_rate' => null]));

    expect($r['ot_pay'])->toBe(170000)
        ->and($r['warnings'])->toBe([]);
});

it('warns when the daily wage is empty', function () {
    $r = calculator()->calculateDay(day(), rates(['daily_wage' => null]));

    expect($r['warnings'])->toContain('Upah harian belum diisi');
});

// --- Prioritas nilai: pekerja → mandor → umum ---

it('prefers worker values, then the foreman group, then general settings', function () {
    $calc = calculator(['general_daily_wage' => '150000', 'general_ot_rate' => '20000']);

    expect($calc->resolveRates(
        worker: ['daily_wage' => 180000, 'ot_rate' => 30000, 'ot_day_hours' => 0],
        group: ['daily_wage' => 170000, 'ot_rate' => 25000, 'ot_day_hours' => 5],
    ))->toBe(['daily_wage' => 180000, 'ot_rate' => 30000, 'ot_day_hours' => 0.0]);

    expect($calc->resolveRates(
        worker: ['daily_wage' => null, 'ot_rate' => null, 'ot_day_hours' => null],
        group: ['daily_wage' => 170000, 'ot_rate' => 25000, 'ot_day_hours' => 0],
    ))->toBe(['daily_wage' => 170000, 'ot_rate' => 25000, 'ot_day_hours' => 0.0]);

    expect($calc->resolveRates(
        worker: ['daily_wage' => null, 'ot_rate' => null, 'ot_day_hours' => null],
        group: ['daily_wage' => null, 'ot_rate' => null, 'ot_day_hours' => null],
    ))->toBe(['daily_wage' => 150000, 'ot_rate' => 20000, 'ot_day_hours' => 6.0]);
});

// --- Gaji bulanan ---

it('sums the month and subtracts cash advances and deductions', function () {
    $calc = calculator();
    $days = [
        $calc->calculateDay(day(), rates()),
        $calc->calculateDay(day(['session2_out' => '16:00']), rates()),
        $calc->calculateDay(overtimeOnly('17:00', '20:00'), rates()),
        $calc->calculateDay(day(['status' => 'sakit']), rates()),
    ];

    $s = $calc->summarize($days, cashAdvance: 50000, deduction: 10000);

    expect($s['days_present'])->toBe(3)
        ->and($s['gross'])->toBe(170000 + 148750 + 75000)
        ->and($s['net'])->toBe(170000 + 148750 + 75000 - 60000)
        ->and($s['warnings'])->toBe([]);
});

it('carries a cash advance larger than the salary to next month with a warning', function () {
    $calc = calculator();
    $s = $calc->summarize([$calc->calculateDay(day(), rates())], cashAdvance: 200000, deduction: 0);

    expect($s['net'])->toBe(0)
        ->and($s['carry_out'])->toBe(30000)
        ->and($s['warnings'][0])->toContain('dibawa ke bulan berikutnya');
});

it('shows a negative net with a warning when carry-over is off', function () {
    $calc = calculator(['cash_advance_carry_over' => '0']);
    $s = $calc->summarize([$calc->calculateDay(day(), rates())], cashAdvance: 200000, deduction: 0);

    expect($s['net'])->toBe(-30000)
        ->and($s['carry_out'])->toBe(0)
        ->and($s['warnings'][0])->toContain('minus');
});

it('subtracts the carried-in balance from last month', function () {
    $calc = calculator();
    $s = $calc->summarize([$calc->calculateDay(day(), rates())], cashAdvance: 0, deduction: 0, carryIn: 30000);

    expect($s['net'])->toBe(140000);
});
