<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('calendar_schedules');
    }

    public function down(): void
    {
        Schema::create('calendar_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->unique()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->date('week_start')->nullable();

            $table->json('schedule');

            $table->timestamps();
        });
    }
};
