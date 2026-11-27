<?php

namespace Database\Factories;

use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Worker>
 */
class WorkerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'nik' => fake()->unique()->numerify('################'),
            'address' => fake()->city(),
            'position' => 'Helper',
            'daily_wage' => 170000,
            'status' => Worker::STATUS_ACTIVE,
        ];
    }

    public function foreman(array $group = []): static
    {
        return $this->state(fn () => ['position' => Worker::FOREMAN_POSITION] + $group);
    }
}
