# ArahPay

Sistem penggajian pekerja harian PT Arah Energi Indonesia.

## Kebutuhan

- PHP 8.3 atau lebih baru (ekstensi: pdo_mysql, mbstring, zip, gd, xml)
- Composer
- MySQL 8 / MariaDB

## Instalasi

1. Buat database kosong, misalnya `arah_pay`.
2. Jalankan:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. Buka `.env`, lalu isi:
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` sesuai database.
   - `ADMIN_USERNAME` dan `ADMIN_PASSWORD` untuk akun admin pertama.
4. Buat tabel dan akun admin:

   ```bash
   php artisan migrate --seed
   ```

5. Jalankan aplikasi:

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`, lalu login dengan akun admin dari `.env`.

## Data contoh (opsional)

Untuk mencoba aplikasi dengan data fiktif (27 pekerja, presensi Oktober–November 2026):

```bash
php artisan db:seed --class=DemoSeeder
```

Jangan dijalankan di server yang dipakai sungguhan. Untuk mengosongkan kembali (semua data terhapus, akun admin dibuat ulang):

```bash
php artisan migrate:fresh --seed
```

## Saat dipasang di server (VPS)

1. Di `.env`, ubah `APP_ENV=production`, `APP_DEBUG=false`, dan isi `APP_URL` dengan alamat aplikasi.
2. Isi `ADMIN_USERNAME` dan `ADMIN_PASSWORD` (minimal 8 karakter, jangan `password`).
3. Buat tabel, lalu buat akun admin sekali saja:

   ```bash
   php artisan migrate --force
   php artisan db:seed --class=AdminAccountSeeder --force
   ```

   Setelah akun dibuat, file `database/seeders/AdminAccountSeeder.php` otomatis terhapus dari server.
4. Hapus nilai `ADMIN_PASSWORD` dari `.env` di server.
