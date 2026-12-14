<?php

namespace App\Services;

use App\Models\SchoolSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class SchoolBrandingService
{
    public const CACHE_KEY = 'school_branding_config_v2';

    public const DEFAULT_LOGO = 'vendor/adminlte/dist/assets/img/AdminLTELogo.png';

    public function applyToAdminLte(): void
    {
        $branding = $this->resolve();

        $logoPath = $branding['logo_path'];
        $schoolName = $branding['name'];
        $shortName = Str::limit($schoolName, 24);
        $version = $branding['version'] ?? 1;
        $timezone = $branding['timezone'] ?? (string) config('app.timezone', 'Asia/Jakarta');
        $timezoneLabel = $branding['timezone_label'] ?? SchoolSetting::timezoneAbbreviation($timezone);

        config([
            'app.timezone' => $timezone,
            'app.timezone_label' => $timezoneLabel,
            'adminlte.title' => $schoolName,
            'adminlte.title_postfix' => ' | '.$schoolName,
            'adminlte.logo' => '<b>'.e($shortName).'</b>',
            'adminlte.logo_img' => $logoPath,
            'adminlte.logo_img_class' => 'brand-image rounded shadow-sm',
            'adminlte.logo_img_alt' => $schoolName,
            'adminlte.auth_logo.enabled' => true,
            'adminlte.auth_logo.img.path' => $logoPath,
            'adminlte.auth_logo.img.alt' => $schoolName,
            'adminlte.auth_logo.img.class' => 'school-auth-logo',
            'adminlte.auth_logo.img.width' => 72,
            'adminlte.auth_logo.img.height' => 72,
            'adminlte.preloader.enabled' => true,
            'adminlte.preloader.mode' => 'fullscreen',
            'adminlte.preloader.img.path' => $logoPath,
            'adminlte.preloader.img.alt' => $schoolName,
            'adminlte.preloader.img.effect' => 'animation__shake',
            'adminlte.preloader.img.width' => 72,
            'adminlte.preloader.img.height' => 72,
            'adminlte.school_name' => $schoolName,
            'adminlte.school_logo_url' => asset($logoPath).'?v='.$version,
            'adminlte.school_favicon_url' => asset($logoPath).'?v='.$version,
        ]);

        if (@date_default_timezone_set($timezone) === false) {
            date_default_timezone_set('Asia/Jakarta');
        }
    }

    /**
     * @return array{name: string, logo_path: string, version: int, timezone: string, timezone_label: string}
     */
    public function resolve(): array
    {
        try {
            if (! Schema::hasTable('school_settings')) {
                return $this->fallback();
            }

            return Cache::remember(self::CACHE_KEY, 3600, function (): array {
                $setting = SchoolSetting::query()->first();

                if (! $setting) {
                    return $this->fallback();
                }

                $logoPath = self::DEFAULT_LOGO;
                if ($setting->logo_path && Storage::disk('public')->exists($setting->logo_path)) {
                    $logoPath = 'storage/'.$setting->logo_path;
                }

                $timezone = trim((string) ($setting->timezone ?? '')) ?: 'Asia/Jakarta';

                return [
                    'name' => $setting->name ?: (string) config('app.name', 'Jurnal Mengajar Guru'),
                    'logo_path' => $logoPath,
                    'version' => $setting->updated_at?->timestamp ?? 1,
                    'timezone' => $timezone,
                    'timezone_label' => SchoolSetting::timezoneAbbreviation($timezone),
                ];
            });
        } catch (Throwable) {
            return $this->fallback();
        }
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{name: string, logo_path: string, version: int, timezone: string, timezone_label: string}
     */
    protected function fallback(): array
    {
        $timezone = (string) config('app.timezone', 'Asia/Jakarta');

        return [
            'name' => (string) config('app.name', 'Jurnal Mengajar Guru'),
            'logo_path' => self::DEFAULT_LOGO,
            'version' => 1,
            'timezone' => $timezone,
            'timezone_label' => SchoolSetting::timezoneAbbreviation($timezone),
        ];
    }
}
