<?php

use App\Models\User;
use Database\Seeders\AdminAccountSeeder;
use Illuminate\Support\Facades\Hash;

beforeEach(function () {
    if (! class_exists(AdminAccountSeeder::class)) {
        $this->markTestSkipped('AdminAccountSeeder sudah dihapus setelah dipakai.');
    }

    config(['arahpay.admin' => ['name' => 'Admin', 'username' => 'admin', 'password' => 'rahasia-uji-123']]);
});

it('creates the admin account from .env values and keeps the file outside production', function () {
    $this->seed(AdminAccountSeeder::class);

    $admin = User::firstWhere('username', 'admin');

    expect($admin->role)->toBe(User::ROLE_ADMIN)
        ->and(Hash::check('rahasia-uji-123', $admin->password))->toBeTrue()
        ->and(file_exists(database_path('seeders/AdminAccountSeeder.php')))->toBeTrue();
});

it('does not overwrite an existing account', function () {
    User::factory()->create(['username' => 'admin', 'password' => 'sandi-lama-123']);

    $this->seed(AdminAccountSeeder::class);

    expect(User::count())->toBe(1)
        ->and(Hash::check('sandi-lama-123', User::first()->password))->toBeTrue();
});

it('refuses to run without a password', function () {
    config(['arahpay.admin.password' => '']);

    $this->seed(AdminAccountSeeder::class);
})->throws(RuntimeException::class, 'ADMIN_PASSWORD belum diisi');
