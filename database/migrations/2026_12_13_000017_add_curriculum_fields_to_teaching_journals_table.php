<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('teaching_journals', function (Blueprint $table) {
            $table->unsignedTinyInteger('week_number')->nullable()->after('date');
            $table->unsignedSmallInteger('meeting_number')->nullable()->after('week_number');
            $table->text('learning_objective')->nullable()->after('end_period');
            $table->text('evaluation')->nullable()->after('learning_activities');
            $table->text('follow_up')->nullable()->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('teaching_journals', function (Blueprint $table) {
            $table->dropColumn([
                'week_number',
                'meeting_number',
                'learning_objective',
                'evaluation',
                'follow_up',
            ]);
        });
    }
};
