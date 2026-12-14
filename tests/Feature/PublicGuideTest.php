<?php

namespace Tests\Feature;

use App\Http\Controllers\PublicGuideController;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicGuideTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_access_public_guide_page_without_credentials_exposed(): void
    {
        $response = $this->get(route('guide.public'));

        $response->assertOk()
            ->assertSee('Cara Penggunaan Aplikasi Jurnal Mengajar')
            ->assertSee('BAB I')
            ->assertSee('BAB II')
            ->assertSee('BAB III')
            ->assertSee('BAB IV')
            ->assertSee('Pertanyaan yang Sering Diajukan (FAQ)')
            ->assertDontSee('admin@sekolah.sch.id')
            ->assertDontSee('kepsek@sekolah.sch.id');
    }

    public function test_login_page_displays_links_to_public_guide_and_pdf(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Panduan Penggunaan Aplikasi')
            ->assertSee(route('guide.public'))
            ->assertSee(route('guide.pdf'));
    }

    public function test_public_guide_pdf_endpoint_streams_pdf_when_available(): void
    {
        if (! Storage::disk('public')->exists(PublicGuideController::PUBLIC_PDF_FILENAME)) {
            $this->markTestSkipped('Public PDF handbook file has not been generated yet.');
        }

        $response = $this->get(route('guide.pdf'));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
    }
}
