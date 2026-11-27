<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->unsignedBigInteger('amount');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['worker_id', 'date']);
        });

        Schema::create('deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('worker_id')->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('type', 100);
            $table->unsignedBigInteger('amount');
            $table->string('note')->nullable();
            $table->timestamps();

            $table->index(['worker_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('deductions');
        Schema::dropIfExists('cash_advances');
    }
};
