<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_periods', function (Blueprint $table) {
            $table->time('friday_start_time')->nullable()->after('end_time');
            $table->time('friday_end_time')->nullable()->after('friday_start_time');
        });
    }

    public function down(): void
    {
        Schema::table('lesson_periods', function (Blueprint $table) {
            $table->dropColumn(['friday_start_time', 'friday_end_time']);
        });
    }
};
