<?php

use App\Models\Attendance;
use App\Models\User;
use App\Models\Worker;
use Database\Seeders\DemoSeeder;

it('seeds realistic demo data that every page can show', function () {
    $this->seed(DemoSeeder::class);

    expect(Worker::count())->toBe(27)
        ->and(Worker::foremen()->count())->toBe(3)
        ->and(Attendance::count())->toBeGreaterThan(1000)
        ->and(Attendance::where('is_late', true)->exists())->toBeTrue()
        ->and(Attendance::whereNotNull('ot_start')->exists())->toBeTrue();

    $this->actingAs(User::factory()->create());

    foreach ([
        route('dashboard', ['month' => '2026-10']),
        route('payroll.index', ['month' => '2026-10']),
        route('reports.index', ['month' => '2026-11']),
        route('attendances.recap', ['month' => '2026-11']),
        route('attendances.daily', ['date' => '2026-11-24']),
    ] as $url) {
        $this->get($url)->assertOk();
    }

    // Kasbon besar di Oktober dibawa ke November.
    $this->get(route('payroll.index', ['month' => '2026-10']))->assertSee('dibawa ke bulan berikutnya');
});

it('can run twice without duplicating data', function () {
    $this->seed(DemoSeeder::class);
    $count = Attendance::count();

    $this->seed(DemoSeeder::class);

    expect(Attendance::count())->toBe($count)
        ->and(Worker::count())->toBe(27);
});
