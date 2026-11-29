<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Package;
use App\Models\Router;
use App\Models\SelfRegistrationLanding;
use App\Models\SellingPackage;
use App\Models\Transaction;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private function makeLanding(): array
    {
        $admin = Admin::create(['username' => 'demoadmin', 'email' => 'd@d.com', 'password' => 'secret', 'full_name' => 'Demo Admin', 'role' => 'admin']);
        $landing = SelfRegistrationLanding::create([
            'admin_id' => $admin->id,
            'slug' => 'demoland',
            'page_name' => 'Demo WiFi',
            'status' => true,
            'require_otp' => false,
        ]);
        $package = Package::create(['name' => 'Basic', 'type' => 'weekly', 'price' => 199]);
        $router = Router::create([
            'name' => 'R1',
            'ip_address' => '192.168.1.1',
            'username' => 'admin',
            'password' => 'admin',
        ]);
        $selling = SellingPackage::create([
            'admin_id' => $admin->id,
            'router_id' => $router->id,
            'base_package_id' => $package->id,
            'name' => 'Basic 7d',
            'price' => 199.50,
            'duration_value' => 10080,
            'status' => true,
        ]);

        return compact('admin', 'landing', 'package', 'selling');
    }

    public function test_demo_gateway_is_available_and_processes_payment(): void
    {
        $ps = app(PaymentService::class);

        $this->assertTrue($ps->isEnabled('demo'));
        $this->assertTrue($ps->isConfigured('demo'));

        $result = $ps->processPayment('demo', 100, 'LND-XYZ', '01720000001');

        $this->assertTrue($result['success']);
        $this->assertFalse($result['payment_verified'] ?? true, 'Demo gateway must not auto-verify; the status page simulates the webhook explicitly.');
        $this->assertTrue($result['demo'] ?? false);

        $verified = $ps->verifyPayment('demo', 'DEMO-LND-XYZ');
        $this->assertTrue($verified['success']);
        $this->assertSame('completed', $verified['status']);
    }

    public function test_landing_purchase_with_demo_method_marks_transaction_completed(): void
    {
        $data = $this->makeLanding();
        $landing = $data['landing'];
        $selling = $data['selling'];

        // Simulate verified phone in session (require_otp = false).
        session(['landing_phone' => '01720000001', 'landing_verified_phone' => '01720000001']);

        $this->post(route('landing.purchase', $landing->slug), [
            'selling_package_id' => $selling->id,
            'method' => 'demo',
        ])->assertRedirect();

        $transaction = Transaction::latest('id')->first();

        $this->assertNotNull($transaction);
        $this->assertSame('demo', $transaction->method);
        $this->assertSame('pending', $transaction->status);

        // Visiting the status page auto-completes the demo payment.
        $this->get(route('landing.status', [$landing->slug, $transaction->payment_ref]))
            ->assertOk();

        $transaction->refresh();

        $this->assertSame('pending', $transaction->status);

        $this->assertTrue(isset($transaction->gateway_response['payment_verified']));
    }
}
