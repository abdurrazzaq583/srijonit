<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationRoutesTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_redirects_to_admin_login(): void
    {
        $this->get('/')->assertRedirect('/admin/login');
    }

    public function test_admin_login_page_renders(): void
    {
        $this->get(route('admin.login'))->assertOk();
    }

    public function test_super_admin_login_page_renders(): void
    {
        $this->get(route('sa.login'))->assertOk();
    }

    public function test_reseller_login_page_renders(): void
    {
        $this->get(route('reseller.login'))->assertOk();
    }

    public function test_hotspot_login_page_renders(): void
    {
        $this->get(route('hotspot.login'))->assertOk();
    }

    public function test_health_endpoint_is_ok(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_guest_cannot_reach_admin_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
    }
}
