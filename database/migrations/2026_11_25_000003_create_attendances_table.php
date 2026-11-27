<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('status', 10)->default('hadir');
            $table->time('session1_in')->nullable();
            $table->time('session1_out')->nullable();
            $table->time('session2_in')->nullable();
            $table->time('session2_out')->nullable();
            $table->decimal('paid_hours_override', 5, 2)->nullable();
            $table->time('ot_start')->nullable();
            $table->time('ot_end')->nullable();
            $table->string('work_location')->nullable();
            $table->boolean('is_late')->default(false);
            $table->string('note')->nullable();
            $table->timestamps();

            $table->unique(['worker_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
