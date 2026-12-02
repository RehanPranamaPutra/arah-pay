<?php

use App\Models\Attendance;
use App\Models\User;
use App\Models\Worker;

beforeEach(fn () => $this->actingAs(User::factory()->create()));

it('shows the worker page', function () {
    Worker::factory()->create(['name' => 'Budi']);

    $this->get(route('workers.index'))->assertOk()->assertSee('Budi')->assertSee('Daftar Pekerja');
});

it('creates a worker linked to a foreman typed by name', function () {
    $foreman = Worker::factory()->foreman()->create(['name' => 'Budi Santoso']);

    $this->post(route('workers.store'), [
        'name' => 'M. Ali', 'nik' => '001', 'position' => 'Welder',
        'daily_wage' => 170000, 'foreman_name' => ' budi santoso ', 'status' => 'active',
    ])->assertRedirect(route('workers.index'));

    expect(Worker::firstWhere('nik', '001')->foreman_id)->toBe($foreman->id);
});

it('rejects a foreman name that is not registered', function () {
    $this->post(route('workers.store'), [
        'name' => 'M. Ali', 'nik' => '001', 'position' => 'Welder', 'foreman_name' => 'Budi Santosa', 'status' => 'active',
    ])->assertSessionHasErrors('foreman_name');

    expect(Worker::count())->toBe(0);
});

it('accepts a manually typed position and normalizes Mandor', function () {
    $this->post(route('workers.store'), ['name' => 'A', 'nik' => '010', 'position' => 'Operator Crane', 'status' => 'active']);
    $this->post(route('workers.store'), ['name' => 'B', 'nik' => '011', 'position' => 'mandor', 'status' => 'active']);

    expect(Worker::firstWhere('nik', '010')->position)->toBe('Operator Crane')
        ->and(Worker::firstWhere('nik', '011')->isForeman())->toBeTrue()
        ->and(Worker::foremen()->pluck('nik')->all())->toBe(['011']);
});

it('saves a manual overtime rule for a worker', function () {
    $this->post(route('workers.store'), [
        'name' => 'A', 'nik' => '012', 'position' => 'Welder', 'ot_day_hours_override' => '5', 'status' => 'active',
    ])->assertSessionHasNoErrors();

    expect(Worker::firstWhere('nik', '012')->ot_day_hours_override)->toBe(5.0);
});

it('rejects a duplicate NIK', function () {
    Worker::factory()->create(['nik' => '001']);

    $this->post(route('workers.store'), ['name' => 'X', 'nik' => '001', 'position' => 'Helper', 'status' => 'active'])
        ->assertSessionHasErrors(['nik' => 'NIK sudah terdaftar.']);
});

it('allows several workers without NIK', function () {
    $this->post(route('workers.store'), ['name' => 'A', 'nik' => '', 'position' => 'Helper', 'status' => 'active'])->assertSessionHasNoErrors();
    $this->post(route('workers.store'), ['name' => 'B', 'position' => 'Helper', 'status' => 'active'])->assertSessionHasNoErrors();

    expect(Worker::whereNull('nik')->count())->toBe(2);
});

it('never gives a foreman a foreman', function () {
    $other = Worker::factory()->foreman()->create();

    $this->post(route('workers.store'), [
        'name' => 'Mandor Baru', 'nik' => '002', 'position' => 'Mandor', 'foreman_name' => $other->name, 'status' => 'active',
    ]);

    expect(Worker::firstWhere('nik', '002')->foreman_id)->toBeNull();
});

it('deactivates instead of deleting a worker who has attendance', function () {
    $worker = Worker::factory()->create();
    Attendance::factory()->for($worker)->create();

    $this->delete(route('workers.destroy', $worker));

    expect($worker->fresh())->not->toBeNull()
        ->and($worker->fresh()->status)->toBe(Worker::STATUS_INACTIVE);
});

it('deletes a worker without any records', function () {
    $worker = Worker::factory()->create();

    $this->delete(route('workers.destroy', $worker));

    expect($worker->fresh())->toBeNull();
});

it('saves the foreman group rules', function () {
    $foreman = Worker::factory()->foreman()->create();

    $this->patch(route('workers.group-rule', $foreman), [
        'group_ot_day_hours' => '0', 'group_ot_rate' => 30000, 'group_daily_wage' => 180000,
    ])->assertSessionHasNoErrors();

    expect($foreman->fresh())
        ->group_ot_day_hours->toBe(0.0)
        ->group_ot_rate->toBe(30000)
        ->group_daily_wage->toBe(180000);
});
