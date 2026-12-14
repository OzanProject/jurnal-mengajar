<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->string('agency_name')->nullable()->after('name');
            $table->string('agency_logo_path')->nullable()->after('logo_path');
            $table->string('right_logo_path')->nullable()->after('agency_logo_path');
            $table->string('city', 100)->nullable()->after('address');
            $table->string('curriculum_head_name')->nullable()->after('principal_signature_path');
            $table->string('curriculum_head_nip', 40)->nullable()->after('curriculum_head_name');
        });
    }

    public function down(): void
    {
        Schema::table('school_settings', function (Blueprint $table) {
            $table->dropColumn([
                'agency_name',
                'agency_logo_path',
                'right_logo_path',
                'city',
                'curriculum_head_name',
                'curriculum_head_nip',
            ]);
        });
    }
};
