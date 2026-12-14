<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('extracurriculars', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name', 120);
            $table->string('category', 20)->default('pilihan');
            $table->foreignId('coach_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('external_coach_name', 120)->nullable();
            $table->unsignedTinyInteger('schedule_day')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('location', 120)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['academic_year_id', 'code']);
            $table->index(['academic_year_id', 'is_active']);
        });

        Schema::create('extracurricular_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('extracurricular_id')->constrained('extracurriculars')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('role_title', 50)->default('Anggota');
            $table->date('joined_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['extracurricular_id', 'student_id']);
        });

        Schema::create('extracurricular_journals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->cascadeOnDelete();
            $table->foreignId('extracurricular_id')->constrained('extracurriculars')->cascadeOnDelete();
            $table->foreignId('coach_id')->constrained('users')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedTinyInteger('week_number')->nullable();
            $table->unsignedSmallInteger('meeting_number')->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('location', 120)->nullable();
            $table->string('topic', 255);
            $table->text('learning_objective')->nullable();
            $table->text('activities');
            $table->text('evaluation')->nullable();
            $table->text('notes')->nullable();
            $table->text('follow_up')->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->unsignedSmallInteger('total_members_snapshot')->default(0);
            $table->string('status', 20)->default('submitted');
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->text('principal_note')->nullable();
            $table->timestamps();

            $table->index(['extracurricular_id', 'date']);
            $table->index(['coach_id', 'date']);
            $table->index(['status', 'date']);
        });

        Schema::create('extracurricular_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('extracurricular_journal_id')->constrained('extracurricular_journals')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('status', 10);
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->unique(['extracurricular_journal_id', 'student_id'], 'ekskul_att_journal_student_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extracurricular_attendances');
        Schema::dropIfExists('extracurricular_journals');
        Schema::dropIfExists('extracurricular_members');
        Schema::dropIfExists('extracurriculars');
    }
};
