<?php

namespace Database\Factories;

use App\Models\Attendance;
use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Attendance>
 */
class AttendanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'worker_id' => Worker::factory(),
            'date' => '2024-07-01',
            'status' => 'hadir',
            'session1_in' => '08:00',
            'session1_out' => '12:00',
            'session2_in' => '13:00',
            'session2_out' => '17:00',
        ];
    }
}
