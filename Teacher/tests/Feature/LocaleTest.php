<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_locale_is_bangla(): void
    {
        $this->get('/')->assertOk()->assertSee('লগইন');
    }

    public function test_locale_switch_persists_in_session(): void
    {
        $this->get('/locale/en')->assertRedirect();

        $this->withSession(['locale' => 'en'])->get('/')
            ->assertOk()
            ->assertSee('Login');
    }

    public function test_unsupported_locale_is_ignored(): void
    {
        $this->get('/locale/fr')->assertRedirect();

        $this->withSession(['locale' => 'fr'])->get('/')
            ->assertOk()
            ->assertSee('লগইন');
    }

    public function test_authenticated_dashboard_renders_in_english(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->withSession(['locale' => 'en'])->get('/dashboard')
            ->assertOk()
            ->assertSee('Coin balance');
    }

    public function test_admin_pages_render(): void
    {
        $admin = User::factory()->create(['role' => User::ROLE_SUPER_ADMIN]);

        foreach (['/admin', '/admin/jobs', '/admin/tutors', '/admin/locations', '/admin/applications'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
        }
    }
}
