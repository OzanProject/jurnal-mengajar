<?php

namespace App\Models;

use App\Enums\SchoolLevel;
use App\Enums\WhatsappProvider;
use App\Services\SchoolBrandingService;
use App\Support\PhoneNormalizer;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Throwable;

class SchoolSetting extends Model
{
    /**
     * Preset timezone choices grouped for Indonesian schools plus international/custom options.
     *
     * @return array<string, array<string, string>>
     */
    public static function groupedTimezones(): array
    {
        return [
            'Zona Waktu Indonesia' => [
                'Asia/Jakarta' => 'WIB — Waktu Indonesia Barat (UTC+07:00) • Sumatra, Jawa, Kalbar, Kalteng',
                'Asia/Makassar' => 'WITA — Waktu Indonesia Tengah (UTC+08:00) • Bali, NTB, NTT, Kalsel, Kaltim, Kaltara, Sulawesi',
                'Asia/Jayapura' => 'WIT — Waktu Indonesia Timur (UTC+09:00) • Maluku, Papua',
            ],
            'Sekolah Indonesia Luar Negeri / Internasional' => [
                'Asia/Singapore' => 'SGT — Singapura (UTC+08:00)',
                'Asia/Kuala_Lumpur' => 'MYT — Malaysia / Kuala Lumpur (UTC+08:00)',
                'Asia/Bangkok' => 'ICT — Thailand / Bangkok (UTC+07:00)',
                'Asia/Riyadh' => 'AST — Arab Saudi / Riyadh (UTC+03:00)',
                'Asia/Tokyo' => 'JST — Jepang / Tokyo (UTC+09:00)',
                'Europe/Amsterdam' => 'CET/CEST — Belanda / Amsterdam',
                'UTC' => 'UTC — Coordinated Universal Time (UTC+00:00)',
            ],
            'Kustom' => [
                'custom' => 'Zona Waktu Kustom (Masukkan IANA Timezone lainnya...)',
            ],
        ];
    }

    /**
     * Resolve human-readable short timezone label (WIB, WITA, WIT, or IANA abbreviation).
     */
    public static function timezoneAbbreviation(?string $timezone): string
    {
        $tz = trim((string) $timezone) !== '' ? trim((string) $timezone) : 'Asia/Jakarta';

        return match ($tz) {
            'Asia/Jakarta', 'Asia/Pontianak' => 'WIB',
            'Asia/Makassar' => 'WITA',
            'Asia/Jayapura' => 'WIT',
            default => (static function (string $zone): string {
                try {
                    return (new DateTimeImmutable('now', new DateTimeZone($zone)))->format('T');
                } catch (Throwable) {
                    return 'WIB';
                }
            })($tz),
        };
    }

    public static function isPresetTimezone(?string $timezone): bool
    {
        if (! $timezone || $timezone === 'custom') {
            return false;
        }

        foreach (self::groupedTimezones() as $group) {
            if (array_key_exists($timezone, $group)) {
                return true;
            }
        }

        return false;
    }

    protected static function booted(): void
    {
        static::saved(function (): void {
            SchoolBrandingService::clearCache();
            app(SchoolBrandingService::class)->applyToAdminLte();
        });

        static::deleted(function (): void {
            SchoolBrandingService::clearCache();
            app(SchoolBrandingService::class)->applyToAdminLte();
        });
    }

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'agency_name',
        'npsn',
        'level',
        'custom_level',
        'logo_path',
        'agency_logo_path',
        'right_logo_path',
        'address',
        'city',
        'email',
        'phone',
        'timezone',
        'principal_name',
        'principal_nip',
        'principal_phone',
        'principal_signature_path',
        'curriculum_head_name',
        'curriculum_head_nip',
        'wa_enabled',
        'wa_provider',
        'wa_gateway_url',
        'wa_api_token',
        'wa_reminder_time',
        'wa_digest_time',
        'wa_alpa_alert_enabled',
        'wa_notify_parent',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => SchoolLevel::class,
            'wa_enabled' => 'boolean',
            'wa_provider' => WhatsappProvider::class,
            'wa_api_token' => 'encrypted',
            'wa_alpa_alert_enabled' => 'boolean',
            'wa_notify_parent' => 'boolean',
        ];
    }

    protected function principalPhone(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => PhoneNormalizer::normalize($value),
        );
    }

    /**
     * Retrieve the single school settings row, creating a default if none exists.
     */
    public static function current(): self
    {
        return static::query()->first() ?? static::query()->create([
            'name' => 'SMA Negeri 1 Nusantara',
            'npsn' => '20100001',
            'level' => SchoolLevel::Sma,
            'address' => 'Jl. Pendidikan No. 1, Indonesia',
            'principal_name' => 'Drs. H. Ahmad Fauzi, M.Pd.',
            'principal_nip' => '197001011998021001',
            'principal_phone' => '6281200000001',
            'wa_enabled' => false,
            'wa_provider' => WhatsappProvider::Fonnte,
            'wa_gateway_url' => config('whatsapp.url', 'https://api.fonnte.com/send'),
            'wa_reminder_time' => '15:00:00',
            'wa_digest_time' => '14:30:00',
            'wa_alpa_alert_enabled' => false,
            'wa_notify_parent' => false,
        ]);
    }

    public function effectiveGatewayUrl(): string
    {
        return $this->wa_gateway_url
            ?: config('whatsapp.url')
            ?: ($this->wa_provider?->defaultEndpoint() ?? WhatsappProvider::Fonnte->defaultEndpoint());
    }

    public function effectiveApiToken(): string
    {
        return (string) ($this->wa_api_token ?: config('whatsapp.token', ''));
    }

    public function getDisplayLevelAttribute(): string
    {
        if ($this->level === SchoolLevel::Lainnya) {
            return trim((string) $this->custom_level) !== ''
                ? trim((string) $this->custom_level)
                : 'Lainnya';
        }

        return $this->level?->shortLabel() ?? '-';
    }

    public function getDisplayLevelFullAttribute(): string
    {
        if ($this->level === SchoolLevel::Lainnya) {
            return $this->display_level;
        }

        return $this->level?->label() ?? '-';
    }

    public function getMinistryLabelAttribute(): string
    {
        return $this->level?->ministry() ?? 'Kustom';
    }

    public function getTimezoneLabelAttribute(): string
    {
        return self::timezoneAbbreviation($this->timezone);
    }

    /**
     * Convert a public-disk image path into a base64 data URI for reliable DomPDF embedding.
     */
    public static function storageImageToDataUri(?string $relativePath): ?string
    {
        if (! $relativePath) {
            return null;
        }

        $fullPath = storage_path('app/public/'.$relativePath);
        if (! is_file($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath) ?: 'image/png';
        $content = file_get_contents($fullPath);

        if ($content === false) {
            return null;
        }

        return 'data:'.$mime.';base64,'.base64_encode($content);
    }

    /**
     * Resolve all base64 image data URIs needed for official PDF letterheads & signatures.
     *
     * @return array{logo: ?string, agency_logo: ?string, right_logo: ?string, signature: ?string}
     */
    public function pdfAssets(): array
    {
        return [
            'logo' => self::storageImageToDataUri($this->logo_path),
            'agency_logo' => self::storageImageToDataUri($this->agency_logo_path),
            'right_logo' => self::storageImageToDataUri($this->right_logo_path),
            'signature' => self::storageImageToDataUri($this->principal_signature_path),
        ];
    }
}
