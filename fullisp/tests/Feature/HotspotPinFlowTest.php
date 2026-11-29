<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotspotPinFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_phone_and_pin_fields(): void
    {
        $this->get(route('hotspot.login'))
            ->assertOk()
            ->assertSee('Phone Number')
            ->assertSee('name="pin"', false);
    }

    public function test_forgot_page_loads(): void
    {
        $this->get(route('hotspot.forgot'))
            ->assertOk()
            ->assertSee('Send OTP');
    }

    public function test_forgot_pin_full_flow(): void
    {
        $client = Client::create([
            'username' => 'testpinuser',
            'password' => 'secret123',
            'full_name' => 'Pin Test',
            'phone' => '01720000001',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->post(route('hotspot.forgot.phone'), ['phone' => '01720000001'])
            ->assertRedirect(route('hotspot.forgot'));

        $this->assertTrue(session()->has('hotspot_forgot_otp_code'));

        $code = session('hotspot_forgot_demo_otp') ?? session('hotspot_forgot_otp_code');

        $this->post(route('hotspot.forgot.otp'), ['code' => $code])
            ->assertRedirect(route('hotspot.forgot'));

        $this->assertTrue(session('hotspot_forgot_verified'));

        $this->post(route('hotspot.forgot.confirm'), [
            'pin' => '9876',
            'pin_confirmation' => '9876',
        ])->assertRedirect(route('hotspot.login'));

        $client->refresh();

        $this->assertTrue($client->verifyPin('9876'));
        $this->assertTrue($client->hasPin());
        $this->assertFalse(session()->has('hotspot_forgot_verified'));
    }
}
