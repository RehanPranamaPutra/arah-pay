<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Akun admin dibuat sekali oleh AdminAccountSeeder; di server file itu sudah terhapus.
        if (class_exists(AdminAccountSeeder::class)) {
            $this->call(AdminAccountSeeder::class);
        }
    }
}
