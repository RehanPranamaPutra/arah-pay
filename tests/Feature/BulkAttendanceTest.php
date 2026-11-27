<?php

use App\Models\Attendance;
use App\Models\User;
use App\Models\Worker;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->foreman = Worker::factory()->foreman()->create(['name' => 'Budi']);
    $this->andi = Worker::factory()->create(['name' => 'Andi', 'foreman_id' => $this->foreman->id]);
    $this->cecep = Worker::factory()->create(['name' => 'Cecep', 'foreman_id' => $this->foreman->id]);
    Worker::factory()->create(['name' => 'Bukan Anggota']);
});

function bulkRow(array $overrides = []): array
{
    return array_merge([
        'save' => '1', 'status' => 'hadir',
        'session1_in' => '08:00', 'session1_out' => '12:00',
        'session2_in' => '13:00', 'session2_out' => '17:00',
    ], $overrides);
}

it('lists the foreman and members with default hours', function () {
    $this->get(route('attendances.bulk', ['date' => '2026-11-24', 'foreman' => $this->foreman->id]))
        ->assertOk()
        ->assertSee('Budi')->assertSee('Andi')->assertSee('Cecep')
        ->assertDontSee('Bukan Anggota')
        ->assertSee('value="08:00"', false)
        ->assertSee('value="17:00"', false);
});

it('saves the whole group at once and skips unchecked rows', function () {
    $this->post(route('attendances.bulk.store'), [
        'date' => '2026-11-24',
        'foreman' => $this->foreman->id,
        'rows' => [
            $this->foreman->id => bulkRow(),
            $this->andi->id => bulkRow(['ot_start' => '17:00', 'ot_end' => '20:00', 'work_location' => 'Bintan']),
            $this->cecep->id => bulkRow(['save' => null]),
        ],
    ])->assertRedirect(route('attendances.daily', ['date' => '2026-11-24']));

    expect(Attendance::count())->toBe(2)
        ->and(Attendance::firstWhere('worker_id', $this->andi->id))
        ->work_location->toBe('Bintan')
        ->and(Attendance::firstWhere('worker_id', $this->andi->id)->time('ot_end'))->toBe('20:00');
});

it('updates existing attendance instead of duplicating it', function () {
    Attendance::factory()->for($this->andi)->create(['date' => '2026-11-24']);

    $this->post(route('attendances.bulk.store'), [
        'date' => '2026-11-24',
        'foreman' => $this->foreman->id,
        'rows' => [$this->andi->id => bulkRow(['status' => 'sakit'])],
    ]);

    expect(Attendance::count())->toBe(1)
        ->and(Attendance::first()->status)->toBe('sakit')
        ->and(Attendance::first()->session1_in)->toBeNull();
});

it('shows which worker has an invalid row and saves nothing', function () {
    $this->post(route('attendances.bulk.store'), [
        'date' => '2026-11-24',
        'foreman' => $this->foreman->id,
        'rows' => [
            $this->foreman->id => bulkRow(),
            $this->andi->id => bulkRow(['ot_start' => '17:00']),
        ],
    ])->assertSessionHasErrors();

    expect(session('errors')->all()[0])->toStartWith('Andi:')
        ->and(Attendance::count())->toBe(0);
});

it('ignores workers outside the chosen group', function () {
    $outsider = Worker::firstWhere('name', 'Bukan Anggota');

    $this->post(route('attendances.bulk.store'), [
        'date' => '2026-11-24',
        'foreman' => $this->foreman->id,
        'rows' => [$outsider->id => bulkRow()],
    ]);

    expect(Attendance::count())->toBe(0);
});
