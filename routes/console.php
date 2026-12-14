<?php

use App\Models\SchoolSetting;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Schema;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('jurnal:send-principal-digest')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->when(function (): bool {
        if (! Schema::hasTable('school_settings')) {
            return false;
        }

        $setting = SchoolSetting::query()->first();
        if (! $setting || ! $setting->wa_enabled) {
            return false;
        }

        $targetTime = substr((string) ($setting->wa_digest_time ?: '14:30:00'), 0, 5);
        $tz = $setting->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');

        return now($tz)->format('H:i') >= $targetTime;
    });

Schedule::command('jurnal:send-teacher-reminder')
    ->everyFiveMinutes()
    ->withoutOverlapping()
    ->when(function (): bool {
        if (! Schema::hasTable('school_settings')) {
            return false;
        }

        $setting = SchoolSetting::query()->first();
        if (! $setting || ! $setting->wa_enabled) {
            return false;
        }

        $targetTime = substr((string) ($setting->wa_reminder_time ?: '15:00:00'), 0, 5);
        $tz = $setting->timezone ?: (string) config('app.timezone', 'Asia/Jakarta');

        return now($tz)->format('H:i') >= $targetTime;
    });
