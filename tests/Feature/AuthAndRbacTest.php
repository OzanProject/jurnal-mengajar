<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_redirects_each_role_to_its_own_dashboard(): void
    {
        $admin = User::factory()->admin()->create();
        $kepsek = User::factory()->kepsek()->create();
        $guru = User::factory()->guru()->create();

        $this->actingAs($admin)->get('/home')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($kepsek)->get('/home')->assertRedirect(route('kepsek.dashboard'));
        $this->actingAs($guru)->get('/home')->assertRedirect(route('guru.dashboard'));
    }

    public function test_roles_are_strictly_isolated(): void
    {
        $admin = User::factory()->admin()->create();
        $kepsek = User::factory()->kepsek()->create();
        $guru = User::factory()->guru()->create();

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($admin)->get(route('kepsek.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('guru.dashboard'))->assertForbidden();

        $this->actingAs($kepsek)->get(route('kepsek.dashboard'))->assertOk();
        $this->actingAs($kepsek)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($kepsek)->get(route('guru.dashboard'))->assertForbidden();

        $this->actingAs($guru)->get(route('guru.dashboard'))->assertOk();
        $this->actingAs($guru)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($guru)->get(route('kepsek.dashboard'))->assertForbidden();
    }

    public function test_inactive_user_is_logged_out_and_redirected_to_login(): void
    {
        $inactiveGuru = User::factory()->guru()->inactive()->create();

        $this->actingAs($inactiveGuru)
            ->get(route('guru.dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }
}
