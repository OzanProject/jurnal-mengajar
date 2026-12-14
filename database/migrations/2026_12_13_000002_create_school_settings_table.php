<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('npsn', 20)->nullable();
            $table->enum('level', ['SD', 'SMP', 'SMA', 'SMK'])->default('SMA');
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('principal_name');
            $table->string('principal_nip', 30)->nullable();
            $table->string('principal_phone', 20)->nullable();
            $table->string('principal_signature_path')->nullable();
            $table->boolean('wa_enabled')->default(false);
            $table->string('wa_provider', 30)->default('fonnte');
            $table->string('wa_gateway_url')->nullable();
            $table->text('wa_api_token')->nullable();
            $table->time('wa_reminder_time')->default('15:00:00');
            $table->time('wa_digest_time')->default('14:30:00');
            $table->boolean('wa_alpa_alert_enabled')->default(false);
            $table->boolean('wa_notify_parent')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_settings');
    }
};
