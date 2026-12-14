<?php

namespace Tests\Feature;

use App\Enums\SchoolLevel;
use App\Enums\WhatsappProvider;
use App\Models\SchoolSetting;
use App\Models\User;
use App\Services\SchoolBrandingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolBrandingIntegrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_school_logo_integrates_into_favicon_preloader_sidebar_and_login_page(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();
        $logoFile = UploadedFile::fake()->image('logo-sekolah.png', 256, 256);

        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMK Negeri 7 Nusantara',
                'npsn' => '20269999',
                'level' => SchoolLevel::Smk->value,
                'logo' => $logoFile,
                'principal_name' => 'Drs. H. Suparman, M.Pd.',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting = SchoolSetting::current()->fresh();
        $this->assertNotNull($setting->logo_path);
        Storage::disk('public')->assertExists($setting->logo_path);

        app(SchoolBrandingService::class)->applyToAdminLte();
        $expectedLogoSegment = 'storage/'.$setting->logo_path;

        // 1. Admin dashboard must contain logo in Favicon, Preloader, and Sidebar brand.
        $dashboardResponse = $this->actingAs($admin)->get(route('admin.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardHtml = $dashboardResponse->getContent();

        $this->assertStringContainsString('<link rel="icon" href="', $dashboardHtml);
        $this->assertStringContainsString($expectedLogoSegment, $dashboardHtml);
        $this->assertStringContainsString('id="adminlte-preloader"', $dashboardHtml);
        $this->assertStringContainsString('SMK Negeri 7 Nusantara', $dashboardHtml);

        // Verify config applied to all AdminLTE touchpoints
        $this->assertSame($expectedLogoSegment, config('adminlte.logo_img'));
        $this->assertSame($expectedLogoSegment, config('adminlte.preloader.img.path'));
        $this->assertTrue((bool) config('adminlte.preloader.enabled'));
        $this->assertSame($expectedLogoSegment, config('adminlte.auth_logo.img.path'));
        $this->assertTrue((bool) config('adminlte.auth_logo.enabled'));

        // 2. Login page must render Favicon, Auth Logo, and School Name.
        auth()->logout();
        $loginResponse = $this->get(route('login'));
        $loginResponse->assertOk();
        $loginHtml = $loginResponse->getContent();

        $this->assertStringContainsString('<link rel="icon" href="', $loginHtml);
        $this->assertStringContainsString($expectedLogoSegment, $loginHtml);
        $this->assertStringContainsString('school-auth-logo', $loginHtml);
        $this->assertStringContainsString('SMK Negeri 7 Nusantara', $loginHtml);
    }

    public function test_three_zone_official_letterhead_logos_and_curriculum_head_save_cleanly(): void
    {
        Storage::fake('public');

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMP NEGERI 4 KADUPANDAK',
                'agency_name' => 'PEMERINTAH KABUPATEN CIANJUR',
                'npsn' => '20270948',
                'level' => SchoolLevel::Smp->value,
                'address' => 'Jalan Kebonkaret Rt.05 Rw.01 Desa Pasirdalem Kec.Kadupandak-Cianjur (43268)',
                'city' => 'Kadupandak',
                'email' => 'smpn4kadupandak@gmail.com',
                'phone' => '(0263) 123456',
                'principal_name' => 'N. ROHANI, S.Pd., M.Pd',
                'principal_nip' => '19690923 199802 2 002',
                'curriculum_head_name' => 'DIAN ARDIANSYAH, S. Kom',
                'curriculum_head_nip' => '3163778679130043',
                'logo' => UploadedFile::fake()->image('logo-sekolah.png', 128, 128),
                'agency_logo' => UploadedFile::fake()->image('logo-dinas.png', 180, 100),
                'right_logo' => UploadedFile::fake()->image('logo-program.png', 240, 80),
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting = SchoolSetting::current()->fresh();

        $this->assertSame('PEMERINTAH KABUPATEN CIANJUR', $setting->agency_name);
        $this->assertSame('Kadupandak', $setting->city);
        $this->assertSame('smpn4kadupandak@gmail.com', $setting->email);
        $this->assertSame('(0263) 123456', $setting->phone);
        $this->assertSame('DIAN ARDIANSYAH, S. Kom', $setting->curriculum_head_name);
        $this->assertSame('3163778679130043', $setting->curriculum_head_nip);

        Storage::disk('public')->assertExists($setting->logo_path);
        Storage::disk('public')->assertExists($setting->agency_logo_path);
        Storage::disk('public')->assertExists($setting->right_logo_path);

        // Verify the rendered official letterhead partial matches the classic Pemda (left) + School (right) serif format.
        $rendered = view('reports.pdf.partials.letterhead', [
            'setting' => $setting,
            'activeYear' => null,
            'pdfAssets' => [
                'agency_logo' => 'data:image/png;base64,AGENCY',
                'logo' => 'data:image/png;base64,SCHOOL',
                'right_logo' => null,
                'signature' => null,
            ],
            'documentHeading' => 'LAPORAN JURNAL MENGAJAR BULANAN',
        ])->render();

        $this->assertStringContainsString('PEMERINTAH KABUPATEN CIANJUR', $rendered);
        $this->assertStringContainsString('SMP NEGERI 4 KADUPANDAK', $rendered);
        $this->assertStringContainsString('Alamat : Jalan Kebonkaret', $rendered);
        $this->assertStringContainsString('smpn4kadupandak@gmail.com', $rendered);
        $this->assertStringContainsString('NPSN : 20270948', $rendered);
        $this->assertStringContainsString('data:image/png;base64,AGENCY', $rendered);
        $this->assertStringContainsString('data:image/png;base64,SCHOOL', $rendered);
        $this->assertStringContainsString('border-top: 1px solid #000000; border-bottom: 3px solid #000000;', $rendered);

        // Removing uploaded logos deletes storage files and clears DB paths cleanly
        $oldRightPath = $setting->right_logo_path;
        $oldAgencyPath = $setting->agency_logo_path;

        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMP NEGERI 4 KADUPANDAK',
                'level' => SchoolLevel::Smp->value,
                'principal_name' => 'N. ROHANI, S.Pd., M.Pd',
                'remove_right_logo' => '1',
                'remove_agency_logo' => '1',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting = $setting->fresh();
        $this->assertNull($setting->right_logo_path);
        $this->assertNull($setting->agency_logo_path);
        $this->assertNotNull($setting->logo_path);
        Storage::disk('public')->assertMissing($oldRightPath);
        Storage::disk('public')->assertMissing($oldAgencyPath);
    }

    public function test_school_timezone_setting_applies_globally_for_indonesia_and_custom_iana(): void
    {
        $admin = User::factory()->admin()->create();

        // 1. Switch to WITA (Asia/Makassar)
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'SMA Negeri 1 Makassar',
                'level' => SchoolLevel::Sma->value,
                'timezone' => 'Asia/Makassar',
                'principal_name' => 'Drs. Andi Rahman',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting = SchoolSetting::current()->fresh();
        $this->assertSame('Asia/Makassar', $setting->timezone);
        $this->assertSame('WITA', $setting->timezone_label);
        $this->assertSame('Asia/Makassar', config('app.timezone'));
        $this->assertSame('WITA', config('app.timezone_label'));
        $this->assertSame('Asia/Makassar', date_default_timezone_get());

        // 2. Switch to custom IANA timezone (Asia/Tokyo)
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'Sekolah Republik Indonesia Tokyo',
                'level' => SchoolLevel::Sma->value,
                'timezone' => 'custom',
                'custom_timezone' => 'Asia/Tokyo',
                'principal_name' => 'Drs. Budi Santoso',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertRedirect(route('admin.school-settings.edit'));

        $setting = SchoolSetting::current()->fresh();
        $this->assertSame('Asia/Tokyo', $setting->timezone);
        $this->assertSame('JST', $setting->timezone_label);
        $this->assertSame('Asia/Tokyo', date_default_timezone_get());

        // 3. Invalid custom timezone must fail validation
        $this->actingAs($admin)
            ->put(route('admin.school-settings.update'), [
                'name' => 'Test Invalid TZ',
                'level' => SchoolLevel::Sma->value,
                'timezone' => 'custom',
                'custom_timezone' => 'Mars/Olympus_Mons',
                'principal_name' => 'Drs. Test',
                'wa_provider' => WhatsappProvider::Fonnte->value,
                'wa_reminder_time' => '15:00',
                'wa_digest_time' => '14:30',
            ])
            ->assertSessionHasErrors('custom_timezone');

        // Restore default timezone for subsequent tests
        date_default_timezone_set('Asia/Jakarta');
    }
}
