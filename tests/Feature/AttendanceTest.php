<?php

use App\Models\Attendance;
use App\Models\User;
use App\Models\Worker;
use App\Services\PayrollService;
use App\Services\WorkReport;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->worker = Worker::factory()->create(['name' => 'M. Ali', 'daily_wage' => 170000]);
});

function attendanceInput(array $overrides = []): array
{
    return array_merge([
        'date' => '2024-07-22', 'status' => 'hadir',
        'session1_in' => '08:00', 'session1_out' => '12:00',
        'session2_in' => '13:00', 'session2_out' => '17:00',
    ], $overrides);
}

it('stores attendance with two sessions', function () {
    $this->post(route('attendances.store'), attendanceInput(['worker_id' => $this->worker->id, 'work_location' => 'Bintan']))
        ->assertSessionHasNoErrors();

    $a = Attendance::first();
    expect($a->time('session2_out'))->toBe('17:00')
        ->and($a->work_location)->toBe('Bintan')
        ->and($a->is_late)->toBeFalse();
});

it('allows only one attendance per worker per date', function () {
    Attendance::factory()->for($this->worker)->create(['date' => '2024-07-22']);

    $this->post(route('attendances.store'), attendanceInput(['worker_id' => $this->worker->id]))
        ->assertSessionHasErrors('worker_id');
});

it('stores a date range in one input and the month payroll adds it up', function () {
    // Permintaan klien: input sekali untuk 1/7/2026–15/7/2026.
    Attendance::factory()->for($this->worker)->create(['date' => '2026-07-10', 'status' => 'sakit', 'session1_in' => null, 'session1_out' => null]);

    $this->post(route('attendances.store'), attendanceInput([
        'worker_id' => $this->worker->id, 'date' => '2026-07-01', 'date_to' => '2026-07-15',
    ]))->assertRedirect(route('attendances.index', ['month' => '2026-07']))
        ->assertSessionHas('success', 'Presensi M. Ali 01/07/2026–15/07/2026 disimpan: 14 hari. Dilewati karena sudah ada: 10/07/2026.');

    $payroll = app(PayrollService::class)->forWorker($this->worker, CarbonImmutable::parse('2026-07-01'));

    expect(Attendance::count())->toBe(15)
        ->and(Attendance::whereDate('date', '2026-07-10')->first()->status)->toBe('sakit')
        ->and($payroll['days_present'])->toBe(14)
        ->and($payroll['gross'])->toBe(14 * 170000);
});

it('can skip Sundays in a date range and rejects ranges over 31 days', function () {
    // 5 dan 12 Juli 2026 hari Minggu.
    $this->post(route('attendances.store'), attendanceInput([
        'worker_id' => $this->worker->id, 'date' => '2026-07-01', 'date_to' => '2026-07-15', 'skip_sunday' => '1',
    ]))->assertSessionHasNoErrors();

    expect(Attendance::count())->toBe(13)
        ->and(Attendance::whereDate('date', '2026-07-05')->exists())->toBeFalse();

    $this->post(route('attendances.store'), attendanceInput([
        'worker_id' => $this->worker->id, 'date' => '2026-08-01', 'date_to' => '2026-09-15',
    ]))->assertSessionHasErrors(['date_to' => 'Rentang tanggal maksimal 31 hari.']);

    $this->post(route('attendances.store'), attendanceInput([
        'worker_id' => $this->worker->id, 'date' => '2026-08-10', 'date_to' => '2026-08-01',
    ]))->assertSessionHasErrors('date_to');
});

it('marks late arrival but keeps paying the session hours', function () {
    $this->post(route('attendances.store'), attendanceInput(['worker_id' => $this->worker->id, 'session1_in' => '08:12']));

    expect(Attendance::first()->is_late)->toBeTrue();
});

it('clears the hours when the status is not hadir', function () {
    $this->post(route('attendances.store'), attendanceInput(['worker_id' => $this->worker->id, 'status' => 'sakit']));

    expect(Attendance::first()->session1_in)->toBeNull();
});

it('requires both overtime times', function () {
    $this->post(route('attendances.store'), attendanceInput(['worker_id' => $this->worker->id, 'ot_start' => '18:00']))
        ->assertSessionHasErrors('ot_end');
});

it('shows the daily table grouped per foreman with totals', function () {
    $foreman = Worker::factory()->foreman()->create(['name' => 'Pak Mandor']);
    $this->worker->update(['foreman_id' => $foreman->id]);
    Attendance::factory()->for($foreman)->create(['date' => '2024-07-22']);
    Attendance::factory()->for($this->worker)->create(['date' => '2024-07-22', 'session2_out' => '16:00']);

    $this->get(route('attendances.daily', ['date' => '2024-07-22']))
        ->assertOk()
        ->assertSee('Kelompok Mandor: Pak Mandor')
        ->assertSee('Rp148.750')
        ->assertSee('Rp318.750')
        ->assertSee('TOTAL');
});

it('shows the work report with every date of the month and a total row', function () {
    Attendance::factory()->for($this->worker)->create(['date' => '2024-07-01']);
    Attendance::factory()->for($this->worker)->create(['date' => '2024-07-22', 'session2_out' => '14:00', 'work_location' => 'Bintan']);

    $this->get(route('attendances.work-report', ['worker' => $this->worker->id, 'month' => '2024-07']))
        ->assertOk()
        ->assertSee('LAPORAN KERJA')
        ->assertSee('( M. ALI )')
        ->assertSee('PERIODE: JULI 2024')
        ->assertSee('1-Jul-24')
        ->assertSee('31-Jul-24')
        ->assertSee('Bintan')
        ->assertSee('1,625'); // 1 hari + 0,625 hari
});

it('lays out the work report like the client example', function () {
    // Contoh klien: 4 + 4 jam + lembur 3 jam → LEMBUR 3,0, Total Jam 11, Total Hari 1.
    Attendance::factory()->for($this->worker)->create([
        'date' => '2026-10-01', 'ot_start' => '17:00', 'ot_end' => '20:00', 'work_location' => 'Bintan',
    ]);

    $report = app(WorkReport::class)->build($this->worker, CarbonImmutable::parse('2026-10-01'));
    $first = $report['rows'][0];
    $empty = $report['rows'][1];

    expect($first['date_label'])->toBe('1-Oct-26')
        ->and($first['s1_in'])->toBe('08.00')
        ->and($first['ot_hours'])->toBe(3.0)
        ->and($first['total_hours'])->toBe(11.0)
        ->and($first['total_days'])->toBe(1.0)
        ->and($empty['total_hours'])->toBe(0)
        ->and($empty['total_days'])->toBe(0)
        ->and($empty['note'])->toBe('-')
        ->and($report['totals']['total_hours'])->toBe(11.0);

    $this->get(route('attendances.work-report', ['worker' => $this->worker->id, 'month' => '2026-10']))
        ->assertOk()
        ->assertSee('Karyawan:')
        ->assertSee('Cetak / Print')
        ->assertSeeInOrder(['TOTAL', '4,0', '4,0', '3,0', '11,0', '1,0']);
});

it('exports the work report to Excel', function () {
    Attendance::factory()->for($this->worker)->create(['date' => '2024-07-01']);

    $this->get(route('attendances.work-report.excel', ['worker' => $this->worker->id, 'month' => '2024-07']))
        ->assertOk()
        ->assertDownload('Laporan_Kerja_m_ali_2024-07.xlsx');
})->skip(fn () => ! class_exists(Spreadsheet::class), 'phpspreadsheet belum terpasang');
