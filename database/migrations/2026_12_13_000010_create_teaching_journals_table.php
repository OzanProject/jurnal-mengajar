<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('teaching_journals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('teaching_schedules')->nullOnDelete();
            $table->foreignId('teacher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained('subjects')->cascadeOnDelete();
            $table->foreignId('classroom_id')->constrained('classrooms')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('start_period');
            $table->unsignedTinyInteger('end_period');
            $table->string('topic');
            $table->text('learning_activities');
            $table->text('notes')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('total_students_snapshot')->default(0);
            $table->boolean('is_substitute')->default(false);
            $table->enum('status', ['draft', 'submitted', 'verified', 'revision'])->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->text('principal_note')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['date', 'teacher_id']);
            $table->index('status');
            $table->unique(['schedule_id', 'date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('teaching_journals');
    }
};
