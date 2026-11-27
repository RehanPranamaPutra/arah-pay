<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi klien (28/11/2026):
 * - Aturan lembur diisi manual sebagai angka jam: "lembur X jam = 1 hari". 0 = semua lembur per jam.
 *   Menggantikan pilihan ot_mode_override / group_ot_mode.
 * - Kolom "Jam kerja dibayar" dihapus; jam kerja selalu dihitung dari jam sesi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workers', function (Blueprint $table) {
            $table->decimal('ot_day_hours_override', 4, 2)->nullable()->after('ot_rate_override');
            $table->decimal('group_ot_day_hours', 4, 2)->nullable()->after('group_daily_wage');
        });

        // Pilihan lama → angka jam. "Semua per jam" = 0, "6 jam = 1 hari" = 6.
        foreach (['ot_mode_override' => 'ot_day_hours_override', 'group_ot_mode' => 'group_ot_day_hours'] as $old => $new) {
            DB::table('workers')->where($old, 'hourly')->update([$new => 0]);
            DB::table('workers')->where($old, 'six_hour_daily')->update([$new => 6]);
        }

        Schema::table('workers', function (Blueprint $table) {
            $table->dropColumn(['ot_mode_override', 'group_ot_mode']);
        });

        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn('paid_hours_override');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->decimal('paid_hours_override', 5, 2)->nullable()->after('session2_out');
        });

        Schema::table('workers', function (Blueprint $table) {
            $table->string('ot_mode_override', 20)->nullable()->after('foreman_id');
            $table->string('group_ot_mode', 20)->nullable()->after('ot_rate_override');
        });

        foreach (['ot_day_hours_override' => 'ot_mode_override', 'group_ot_day_hours' => 'group_ot_mode'] as $new => $old) {
            DB::table('workers')->where($new, 0)->update([$old => 'hourly']);
            DB::table('workers')->where($new, '>', 0)->update([$old => 'six_hour_daily']);
        }

        Schema::table('workers', function (Blueprint $table) {
            $table->dropColumn(['ot_day_hours_override', 'group_ot_day_hours']);
        });
    }
};
