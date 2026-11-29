<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\LoginPage;
use App\Models\Package;
use App\Models\PaymentGateway;
use App\Models\Setting;
use App\Models\SuperAdmin;
use App\Models\SuperSetting;
use App\Services\SaasService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedSuperAdmin();
        $this->seedSaaDefaults();
        $this->seedAdmin();
        $this->seedIspPackages();
        $this->seedSettings();
        $this->seedLoginPageConfig();
        $this->seedPackages();
        $this->seedPaymentGateways();

        $this->seedDemoData();
    }

    /**
     * Demo rows are for local development only.
     *
     * Seeding 20 fake routers, clients and admins into a production database
     * would put fictitious devices into the billing and provisioning paths, so
     * this runs only when explicitly asked for, or on a local environment where
     * it is genuinely useful.
     */
    protected function seedDemoData(): void
    {
        $wanted = filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN);

        if (! $wanted && ! app()->environment('local', 'testing')) {
            return;
        }

        $this->call(DummyDataSeeder::class);
    }

    protected function seedSuperAdmin(): void
    {
        SuperAdmin::firstOrCreate(
            ['username' => 'superadmin'],
            [
                'email' => 'superadmin@hotspot.local',
                'password' => Hash::make('admin123'),
                'full_name' => 'Platform Super Admin',
                'status' => true,
            ]
        );
    }

    protected function seedSaaDefaults(): void
    {
        SuperSetting::firstOrCreate(['key' => 'default_user_limit'], ['value' => (string) config('saas.default_user_limit', 100), 'group' => 'saas']);
        SuperSetting::firstOrCreate(['key' => 'default_monthly_fee'], ['value' => (string) config('saas.default_monthly_fee', 0), 'group' => 'saas']);
    }

    protected function seedIspPackages(): void
    {
        $this->call(IspPackageSeeder::class);
    }

    protected function seedAdmin(): void
    {
        $admin = Admin::firstOrCreate(
            ['username' => 'admin'],
            [
                'email' => 'admin@hotspot.local',
                'password' => Hash::make('admin123'),
                'full_name' => 'System Administrator',
                'role' => 'admin',
                'phone' => '01700000000',
                'status' => true,
            ]
        );

        if (! $admin->isp_id) {
            $admin->update([
                'isp_id' => app(SaasService::class)->nextIspId(),
                'approved' => true,
                'billing_start_date' => now()->toDateString(),
                'user_limit' => (int) config('saas.default_user_limit', 100),
                'monthly_fee' => (float) config('saas.default_monthly_fee', 0),
                'advance_balance' => 0,
            ]);
        }

        app(SaasService::class)->ensureCurrentInvoice($admin);
    }

    protected function seedSettings(): void
    {
        $settings = [
            ['key' => 'company_name', 'value' => 'My ISP Hotspot', 'group' => 'general'],
            ['key' => 'currency', 'value' => 'BDT', 'group' => 'payment'],
            ['key' => 'currency_symbol', 'value' => '৳', 'group' => 'payment'],
            ['key' => 'auto_expire_check', 'value' => 'true', 'group' => 'automation'],
            ['key' => 'registration_allowed', 'value' => 'true', 'group' => 'general'],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(['key' => $setting['key']], $setting);
        }
    }

    protected function seedLoginPageConfig(): void
    {
        $pageConfig = [
            ['field_name' => 'title', 'field_value' => 'Welcome to WiFi Hotspot', 'field_type' => 'text'],
            ['field_name' => 'subtitle', 'field_value' => 'Connect to the Internet', 'field_type' => 'text'],
            ['field_name' => 'bg_color', 'field_value' => '#1a1a2e', 'field_type' => 'color'],
            ['field_name' => 'primary_color', 'field_value' => '#e94560', 'field_type' => 'color'],
            ['field_name' => 'secondary_color', 'field_value' => '#0f3460', 'field_type' => 'color'],
            ['field_name' => 'text_color', 'field_value' => '#ffffff', 'field_type' => 'color'],
            ['field_name' => 'welcome_text', 'field_value' => 'Please login to use the internet', 'field_type' => 'text'],
            ['field_name' => 'show_password_field', 'field_value' => 'true', 'field_type' => 'boolean'],
            ['field_name' => 'show_register_button', 'field_value' => 'true', 'field_type' => 'boolean'],
            ['field_name' => 'show_voucher_field', 'field_value' => 'true', 'field_type' => 'boolean'],
            ['field_name' => 'footer_text', 'field_value' => 'Powered by MikroTik Hotspot Manager', 'field_type' => 'text'],
        ];

        foreach ($pageConfig as $field) {
            LoginPage::firstOrCreate(['field_name' => $field['field_name']], $field);
        }
    }

    protected function seedPackages(): void
    {
        $packages = [
            [
                'name' => '1 Hour',
                'type' => 'one_time',
                'duration_value' => 60,
                'price' => 20,
                'speed_limit' => '5M/2M',
                'rate_limit_up' => 5120,
                'rate_limit_down' => 2048,
                'description' => '1 hour access',
                'status' => true,
            ],
            [
                'name' => 'Daily Basic',
                'type' => 'one_time',
                'duration_value' => 1440,
                'price' => 50,
                'speed_limit' => '10M/5M',
                'rate_limit_up' => 10240,
                'rate_limit_down' => 5120,
                'description' => '24 hours - 10 Mbps',
                'status' => true,
            ],
            [
                'name' => 'Daily Premium',
                'type' => 'one_time',
                'duration_value' => 1440,
                'price' => 100,
                'speed_limit' => '20M/10M',
                'rate_limit_up' => 20480,
                'rate_limit_down' => 10240,
                'description' => '24 hours - 20 Mbps',
                'status' => true,
            ],
            [
                'name' => 'Weekly',
                'type' => 'one_time',
                'duration_value' => 10080,
                'price' => 250,
                'speed_limit' => '10M/5M',
                'rate_limit_up' => 10240,
                'rate_limit_down' => 5120,
                'description' => '7 days internet',
                'status' => true,
            ],
            [
                'name' => 'Monthly Basic',
                'type' => 'fix',
                'duration_value' => 43200,
                'price' => 500,
                'speed_limit' => '10M/5M',
                'rate_limit_up' => 10240,
                'rate_limit_down' => 5120,
                'description' => '30 days - 10 Mbps',
                'status' => true,
            ],
            [
                'name' => 'Monthly Premium',
                'type' => 'fix',
                'duration_value' => 43200,
                'price' => 800,
                'speed_limit' => '20M/10M',
                'rate_limit_up' => 20480,
                'rate_limit_down' => 10240,
                'description' => '30 days - 20 Mbps',
                'status' => true,
            ],
            [
                'name' => 'Monthly Ultra',
                'type' => 'fix',
                'duration_value' => 43200,
                'price' => 1200,
                'speed_limit' => '50M/25M',
                'rate_limit_up' => 51200,
                'rate_limit_down' => 25600,
                'description' => '30 days - 50 Mbps',
                'status' => true,
            ],
            [
                'name' => 'Unlimited',
                'type' => 'fix',
                'duration_value' => 432000,
                'price' => 2000,
                'speed_limit' => '100M/50M',
                'rate_limit_up' => 102400,
                'rate_limit_down' => 51200,
                'description' => 'Unlimited internet',
                'status' => true,
            ],
        ];

        foreach ($packages as $package) {
            Package::firstOrCreate(['name' => $package['name']], $package);
        }
    }

    protected function seedPaymentGateways(): void
    {
        $gateways = [
            ['name' => 'bKash', 'slug' => 'bkash', 'status' => true, 'fee_percent' => 1.0],
            ['name' => 'Rocket', 'slug' => 'rocket', 'status' => true, 'fee_percent' => 1.0],
            ['name' => 'Nagad', 'slug' => 'nagad', 'status' => true, 'fee_percent' => 0.75],
            ['name' => 'Manual/Cash', 'slug' => 'manual', 'status' => true, 'fee_percent' => 0],
        ];

        foreach ($gateways as $gateway) {
            PaymentGateway::firstOrCreate(['slug' => $gateway['slug']], $gateway);
        }
    }
}
