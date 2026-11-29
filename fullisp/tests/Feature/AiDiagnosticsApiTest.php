<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiDiagnosticsApiTest extends TestCase
{
    use RefreshDatabase;

    private function seedClient(): Client
    {
        $admin = Admin::create([
            'username' => 'admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Admin',
            'role' => 'admin',
        ]);

        return Client::create([
            'admin_id' => $admin->id,
            'client_id' => 'C-0001',
            'username' => 'c0001',
            'password' => bcrypt('secret1234'),
            'full_name' => 'Test Customer',
            'phone' => '01700000000',
            'registered_by' => 'admin',
            'status' => 'active',
        ]);
    }

    public function test_diagnostics_are_closed_when_no_token_is_configured(): void
    {
        config(['ai.api_token' => '']);

        $this->getJson('/api/ai/diagnostics?phone=01700000000')
            ->assertStatus(503);
    }

    public function test_diagnostics_reject_an_unauthenticated_caller(): void
    {
        $this->seedClient();

        config(['ai.api_token' => 'super-secret-token']);

        $this->getJson('/api/ai/diagnostics?phone=01700000000')
            ->assertStatus(401);

        $this->getJson('/api/ai/diagnostics?phone=01700000000', ['X-AI-Token' => 'wrong-token'])
            ->assertStatus(401);
    }

    public function test_diagnostics_accept_a_valid_bearer_token(): void
    {
        $client = $this->seedClient();

        config(['ai.api_token' => 'super-secret-token']);

        $this->getJson('/api/ai/diagnostics?phone='.$client->phone, [
            'Authorization' => 'Bearer super-secret-token',
        ])->assertOk();
    }
}
