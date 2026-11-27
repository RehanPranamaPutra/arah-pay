<?php

use App\Models\Attendance;
use App\Models\Setting;
use App\Models\User;
use App\Models\Worker;
use App\Services\PeriodRecap;
use App\Support\Month;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    Setting::put(['general_ot_rate' => 25000]);

    $this->foreman = Worker::factory()->foreman()->create(['name' => 'Budi']);
    $this->andi = Worker::factory()->create(['name' => 'Andi', 'foreman_id' => $this->foreman->id]);

    Attendance::factory()->for($this->foreman)->create(['date' => '2024-07-01']);
    Attendance::factory()->for($this->andi)->create(['date' => '2024-07-01', 'ot_start' => '17:00', 'ot_end' => '20:00']);
    Attendance::factory()->for($this->andi)->create(['date' => '2024-07-02', 'session2_out' => '14:00']);
    Attendance::factory()->for($this->andi)->create(['date' => '2024-07-03', 'status' => 'sakit', 'session1_in' => null, 'session1_out' => null, 'session2_in' => null, 'session2_out' => null]);
});

it('builds a worker × date matrix with row and column totals', function () {
    $recap = app(PeriodRecap::class)->build(Month::parse('2024-07'));
    $andi = $recap['groups']->first()['rows']->firstWhere('worker.name', 'Andi');

    expect($recap['dates'])->toHaveCount(31)
        ->and($andi['cells']['2024-07-01']['text'])->toBe('8+3')
        ->and($andi['cells']['2024-07-02']['text'])->toBe('5')
        ->and($andi['cells']['2024-07-03']['text'])->toBe('S')
        ->and($andi['cells']['2024-07-04']['text'])->toBe('')
        ->and($andi['days_present'])->toBe(2)
        ->and($recap['columnTotals']['2024-07-01'])->toMatchArray(['present' => 2, 'work_hours' => 16.0, 'ot_hours' => 3.0])
        ->and($recap['totals']['gross'])->toBe(170000 + 245000 + 106250);
});

it('shows the recap page and exports it to Excel', function () {
    $this->get(route('attendances.recap', ['month' => '2024-07']))
        ->assertOk()
        ->assertSee('Rekap Presensi Juli 2024')
        ->assertSee('Kelompok Mandor: Budi')
        ->assertSee('8+3')
        ->assertSee('16+3')
        ->assertSee('Rp521.250');

    $this->get(route('attendances.recap.excel', ['month' => '2024-07']))
        ->assertOk()
        ->assertDownload('Rekap_Presensi_2024-07.xlsx');
});
