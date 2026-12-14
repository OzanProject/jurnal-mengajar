<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('duty_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('day_of_week');
            $table->string('notes', 150)->nullable();
            $table->timestamps();

            $table->unique(['academic_year_id', 'teacher_id', 'day_of_week']);
            $table->index(['academic_year_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('duty_schedules');
    }
};
