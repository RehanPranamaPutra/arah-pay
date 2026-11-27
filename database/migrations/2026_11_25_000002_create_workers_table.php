<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('nik', 32)->unique();
            $table->string('address')->nullable();
            $table->string('position', 50);
            // Uang disimpan sebagai integer rupiah. Kosong = ikut mandor / pengaturan umum.
            $table->unsignedBigInteger('daily_wage')->nullable();
            $table->foreignId('foreman_id')->nullable()->constrained('workers')->nullOnDelete();
            $table->string('ot_mode_override', 20)->nullable();
            $table->unsignedBigInteger('ot_rate_override')->nullable();
            // Pengaturan kelompok, hanya dipakai di baris pekerja berjabatan Mandor.
            $table->string('group_ot_mode', 20)->nullable();
            $table->unsignedBigInteger('group_ot_rate')->nullable();
            $table->unsignedBigInteger('group_daily_wage')->nullable();
            $table->string('status', 10)->default('active');
            $table->timestamps();

            $table->index(['status', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workers');
    }
};
