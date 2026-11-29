<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use App\Models\IspPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUiRenderTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $package = IspPackage::create([
            'name' => 'Smoke test',
            'user_limit' => 100,
            'price' => 0,
            'is_active' => true,
        ]);

        $this->admin = Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
            'package_id' => $package->id,
        ]);
    }

    public function test_admin_pages_render(): void
    {
        foreach ([
            'admin.dashboard',
            'admin.clients.index',
            'admin.packages.index',
            'admin.vouchers.index',
            'admin.expenses.index',
            'admin.resellers.index',
            'admin.profile.edit',
            'admin.pppoe.clients.index',
            'admin.pppoe.settings.index',
            'admin.pppoe.self-care',
            'admin.pppoe.zones.index',
            'admin.pppoe.log-server.index',
            'admin.pppoe.traffic.index',
            'admin.pppoe.audit.index',
            'admin.settings.index',
            'admin.settings.hotspotApi',
            'admin.reports.index',
            'admin.routers.index',
            'admin.clients.create',
        ] as $route) {
            $response = $this->actingAs($this->admin, 'admin')->get(route($route));
            if ($response->isRedirection()) {
                $this->fail('Redirected to '.$response->headers->get('Location').' for '.$route);
            }
            $response->assertOk('redirected to '.$response->headers->get('Location').' for '.$route);
        }

        $client = Client::create([
            'username' => 'user001',
            'password' => 'secret1234',
            'full_name' => 'Test User',
            'nid' => '12345678901',
        ]);

        foreach ([
            'admin.clients.show',
            'admin.clients.edit',
        ] as $route) {
            $response = $this->actingAs($this->admin, 'admin')->get(route($route, $client->id));
            $response->assertOk('redirected to '.$response->headers->get('Location').' for '.$route);
        }
    }
}
