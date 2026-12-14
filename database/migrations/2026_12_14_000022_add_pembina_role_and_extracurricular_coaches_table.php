<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 30)->default('guru')->change();
            $table->string('coach_institution', 150)->nullable()->after('phone');
        });

        Schema::create('extracurricular_coaches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('extracurricular_id')->constrained('extracurriculars')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('coach_role', 60)->default('Pembina');
            $table->timestamps();

            $table->unique(['extracurricular_id', 'user_id']);
        });

        // Backfill any existing primary coach_id into the multi-coach pivot table.
        $existing = DB::table('extracurriculars')
            ->whereNotNull('coach_id')
            ->get(['id', 'coach_id']);

        $now = now();
        foreach ($existing as $row) {
            DB::table('extracurricular_coaches')->insertOrIgnore([
                'extracurricular_id' => $row->id,
                'user_id' => $row->coach_id,
                'coach_role' => 'Pembina Utama',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('extracurricular_coaches');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn('coach_institution');
        });
    }
};
