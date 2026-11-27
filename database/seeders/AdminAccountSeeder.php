<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Membuat akun admin pertama. Dijalankan SEKALI di server:
 *
 *   php artisan db:seed --class=AdminAccountSeeder --force
 *
 * Username dan sandi diambil dari .env (ADMIN_NAME, ADMIN_USERNAME, ADMIN_PASSWORD),
 * jadi tidak ada sandi di kode atau di GitHub.
 *
 * Di production (APP_ENV=production), file ini menghapus dirinya sendiri setelah akun dibuat.
 * Di laptop (APP_ENV=local) file tetap ada supaya tidak ikut terhapus sebelum di-push.
 */
class AdminAccountSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('arahpay.admin');
        $password = (string) $admin['password'];

        if ($password === '') {
            throw new RuntimeException('ADMIN_PASSWORD belum diisi di .env.');
        }

        if (app()->environment('production')
            && (strlen($password) < 8 || in_array(strtolower($password), ['password', 'admin', 'admin123', '12345678'], true))) {
            throw new RuntimeException('ADMIN_PASSWORD terlalu lemah untuk server. Pakai minimal 8 karakter yang tidak mudah ditebak.');
        }

        if (User::where('username', $admin['username'])->exists()) {
            $this->command?->warn("Akun \"{$admin['username']}\" sudah ada. Tidak ada yang diubah.");
            $this->deleteSelf();

            return;
        }

        User::create([
            'name' => $admin['name'],
            'username' => $admin['username'],
            'password' => $password,
            'role' => User::ROLE_ADMIN,
        ]);

        $this->command?->info("Akun admin \"{$admin['username']}\" dibuat.");
        $this->deleteSelf();
    }

    private function deleteSelf(): void
    {
        if (! app()->environment('production')) {
            return;
        }

        if (@unlink(__FILE__)) {
            $this->command?->info('Seeder akun sudah dihapus dari server. Hapus juga ADMIN_PASSWORD dari .env.');
        } else {
            $this->command?->warn('File seeder tidak bisa dihapus otomatis. Hapus manual: database/seeders/AdminAccountSeeder.php');
        }
    }
}
