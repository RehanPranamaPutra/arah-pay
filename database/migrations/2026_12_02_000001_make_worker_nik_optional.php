<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * NIK boleh kosong (data gaji klien tidak selalu memuat NIK).
 * Tetap unik jika diisi; MySQL/MariaDB mengizinkan banyak NULL pada indeks unik.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            $table->string('nik', 32)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            $table->string('nik', 32)->nullable(false)->change();
        });
    }
};
