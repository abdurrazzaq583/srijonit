<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DummyDataSeeder extends Seeder
{
    public function run(): void
    {
        // Idempotency: remove previously seeded demo rows from tables that have
        // no natural unique key. All other tables are keyed on unique columns.
        DB::table('hotspot_servers')->where('name', 'like', 'hs-%')->delete();
        DB::table('hotspot_actives')->where('session_id', 'like', 'SES-%')->delete();
        DB::table('expenses')->where('remark', 'like', 'SEED-%')->delete();
        DB::table('activity_logs')->where('description', 'like', 'SEED %')->delete();
        DB::table('sa_balances')->where('reference', 'like', 'SAB-%')->delete();
        DB::table('mac_unlock_logs')->where('ip_address', 'like', '10.99.%')->delete();

        $this->seedSuperAdmins();
        $this->seedSuperSettings();
        $this->seedAdmins();
        $this->seedSaInvoices();
        $this->seedSaBalances();
        $this->seedLandings();
        $this->seedRouters();
        $this->seedHotspotServers();
        $this->seedPackages();
        $this->seedSellingPackages();
        $this->seedClients();
        $this->seedRadiusUsers();
        $this->seedVouchers();
        $this->seedHotspotActives();
        $this->seedTransactions();
        $this->seedExpenseCategories();
        $this->seedExpenses();
        $this->seedMacUnlockLogs();
        $this->seedActivityLogs();
        $this->seedSettings();
        $this->seedLoginPages();
        $this->seedPaymentGateways();
    }

    private function now(): string
    {
        return now()->format('Y-m-d H:i:s');
    }

    private function ts(int $daysAgo): string
    {
        return now()->subDays($daysAgo)->format('Y-m-d H:i:s');
    }

    private function d(int $daysAgo): string
    {
        return now()->subDays($daysAgo)->format('Y-m-d');
    }

    private function adminId(string $username): int
    {
        return (int) DB::table('admins')->where('username', $username)->value('id');
    }

    private function id(string $table, string $column, mixed $value): ?int
    {
        return DB::table($table)->where($column, $value)->value('id');
    }

    private function mac(int $n): string
    {
        return sprintf('00:1A:2B:%02X:%02X:%02X', ($n >> 16) & 0xFF, ($n >> 8) & 0xFF, $n & 0xFF);
    }

    protected function seedSuperAdmins(): void
    {
        for ($i = 1; $i <= 19; $i++) {
            $n = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            DB::table('super_admins')->updateOrInsert(
                ['username' => 'sa_staff'.$n],
                [
                    'email' => 'staff'.$n.'@hotspot.local',
                    'password' => Hash::make('password123'),
                    'full_name' => 'Platform Staff '.$n,
                    'phone' => sprintf('018%07d', $i),
                    'avatar' => null,
                    'last_login' => $i % 3 === 0 ? $this->ts($i) : null,
                    'status' => $i % 7 !== 0,
                    'remember_token' => null,
                    'created_at' => $this->ts(30 + $i),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedSuperSettings(): void
    {
        $rows = [
            ['radius_secret', 'system', 'testsecret123'],
            ['radius_host', 'system', 'radius.local'],
            ['radius_shared_secret', 'system', 'testing123'],
            ['api_base_url', 'system', 'http://localhost/hotspot'],
            ['api_mode', 'system', 'radius'],
            ['router_api_host', 'system', '192.168.88.1'],
            ['router_api_username', 'system', 'mikrotik'],
            ['router_api_password', 'system', 'hotspot123'],
            ['hotspot_essid', 'system', 'Hotspot-WiFi'],
            ['hotspot_address', 'system', 'Dhaka, Bangladesh'],
            ['platform_name', 'general', 'Hotspot Manager'],
            ['sa_support_email', 'general', 'support@hotspot.local'],
            ['sa_maintenance_mode', 'general', 'false'],
            ['sa_currency', 'payment', 'BDT'],
            ['sa_registration_policy', 'general', 'open'],
            ['sa_notice_before_days', 'saas', '7'],
            ['sa_grace_days', 'saas', '0'],
            ['sa_billing_currency', 'payment', 'BDT'],
        ];

        foreach ($rows as [$key, $group, $value]) {
            DB::table('super_settings')->updateOrInsert(
                ['key' => $key],
                ['value' => $value, 'group' => $group]
            );
        }
    }

    protected function seedAdmins(): void
    {
        $superAdminId = (int) DB::table('super_admins')->where('username', 'superadmin')->value('id');

        for ($i = 1; $i <= 19; $i++) {
            $n = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $username = 'isp'.$n;
            $monthlyFee = match ($i) {
                1 => 500.00,
                2 => 400.00,
                3 => 800.00,
                default => 0.00,
            };
            $advance = match ($i) {
                1 => 2500.00,
                2 => 1200.00,
                default => 0.00,
            };
            $approved = $i !== 14;
            $status = $i % 13 !== 0;
            $billingStart = now()->startOfMonth()->subMonths($i % 12)->toDateString();

            DB::table('admins')->updateOrInsert(
                ['username' => $username],
                [
                    'email' => $username.'@hotspot.local',
                    'password' => Hash::make('password123'),
                    'full_name' => 'ISP Operator '.$n,
                    'role' => $i === 11 ? 'operator' : 'admin',
                    'phone' => sprintf('017%07d', $i),
                    'avatar' => null,
                    'status' => $status,
                    'last_login' => $this->ts($i),
                    'login_attempts' => 0,
                    'lock_until' => null,
                    'isp_id' => 1087 + $i,
                    'address' => 'Sample Address '.$n.', Dhaka',
                    'user_limit' => $i % 7 === 0 ? 200 : ($i % 5 === 0 ? 150 : 100),
                    'advance_balance' => $advance,
                    'monthly_fee' => $monthlyFee,
                    'billing_start_date' => $billingStart,
                    'approved' => $approved,
                    'approved_by' => $approved ? $superAdminId : null,
                    'permissions' => $i <= 3 ? json_encode(['dashboard', 'routers', 'packages', 'clients', 'vouchers', 'payments', 'reports', 'expenses', 'settings']) : null,
                    'remember_token' => null,
                    'created_at' => $this->ts(200 + $i * 4),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedSaInvoices(): void
    {
        for ($i = 1; $i <= 19; $i++) {
            $username = 'isp'.str_pad((string) $i, 2, '0', STR_PAD_LEFT);
            $admin = DB::table('admins')->where('username', $username)->first();

            $periodStart = $admin->billing_start_date;
            $periodEnd = now()->parse($periodStart)->addMonth()->subDay()->toDateString();
            $invoiceNo = 'BIL-'.$admin->isp_id.'-'.now()->parse($periodStart)->format('Ym');

            $status = match ($i) {
                2 => 'pending',
                3 => 'overdue',
                default => 'paid',
            };

            DB::table('sa_invoices')->updateOrInsert(
                ['invoice_no' => $invoiceNo],
                [
                    'admin_id' => $admin->id,
                    'period_start' => $periodStart,
                    'period_end' => $periodEnd,
                    'amount' => (float) $admin->monthly_fee,
                    'status' => $status,
                    'paid_at' => $status === 'paid' ? $this->now() : null,
                    'method' => $status === 'paid' ? ($admin->monthly_fee > 0 ? 'bkash' : 'manual') : null,
                    'gateway_response' => null,
                    'notes' => 'Seeded demo subscription invoice',
                    'created_at' => $this->ts(30 + $i),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedSaBalances(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        $rows = [
            // Main ISP admin: 5 credits / 7 debits, net 0 (matches advance_balance 0)
            [$main, 'credit', 5000.00, 5000.00, 'bkash'],
            [$main, 'debit', 2000.00, 3000.00, 'manual'],
            [$main, 'credit', 3000.00, 6000.00, 'bkash'],
            [$main, 'debit', 3000.00, 3000.00, 'cash'],
            [$main, 'credit', 2000.00, 5000.00, 'nagad'],
            [$main, 'debit', 1000.00, 4000.00, 'manual'],
            [$main, 'credit', 1500.00, 5500.00, 'bkash'],
            [$main, 'debit', 1000.00, 4500.00, 'manual'],
            [$main, 'credit', 2500.00, 7000.00, 'rocket'],
            [$main, 'debit', 1000.00, 6000.00, 'cash'],
            [$main, 'debit', 3000.00, 3000.00, 'manual'],
            [$main, 'debit', 3000.00, 0.00, 'cash'],
            // ISP 01: net +2500 (matches advance_balance)
            [$isp1, 'credit', 2500.00, 2500.00, 'bkash'],
            [$isp1, 'debit', 1000.00, 1500.00, 'manual'],
            [$isp1, 'debit', 800.00, 700.00, 'cash'],
            [$isp1, 'credit', 1800.00, 2500.00, 'nagad'],
            // ISP 02: net +1200 (matches advance_balance)
            [$isp2, 'credit', 1200.00, 1200.00, 'bkash'],
            [$isp2, 'debit', 500.00, 700.00, 'manual'],
            [$isp2, 'credit', 1500.00, 2200.00, 'rocket'],
            [$isp2, 'debit', 1000.00, 1200.00, 'cash'],
        ];

        foreach ($rows as $idx => [$adminId, $type, $amount, $balanceAfter, $method]) {
            $i = $idx + 1;
            DB::table('sa_balances')->insert([
                'admin_id' => $adminId,
                'type' => $type,
                'amount' => $amount,
                'balance_after' => $balanceAfter,
                'reference' => 'SAB-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'method' => $method,
                'status' => $i === 20 ? 'pending' : 'completed',
                'gateway_response' => null,
                'notes' => 'Seeded demo balance entry',
                'created_by' => $main,
                'created_at' => $this->ts($i * 6),
                'updated_at' => $this->ts($i * 3),
            ]);
        }
    }

    protected function seedRouters(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        $defs = [];
        for ($i = 1; $i <= 14; $i++) {
            $defs[] = ['name' => 'BR-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), 'ip' => '192.168.'.(19 + $i).'.1', 'admin_id' => $main];
        }
        for ($i = 1; $i <= 3; $i++) {
            $defs[] = ['name' => 'ISP1-RT-'.$i, 'ip' => '192.168.'.(39 + $i).'.1', 'admin_id' => $isp1];
        }
        for ($i = 1; $i <= 3; $i++) {
            $defs[] = ['name' => 'ISP2-RT-'.$i, 'ip' => '192.168.'.(49 + $i).'.1', 'admin_id' => $isp2];
        }

        $statuses = [
            'online', 'online', 'online', 'online', 'online', 'online', 'online', 'online',
            'offline', 'online', 'maintenance', 'online', 'online', 'online', 'online', 'online',
            'offline', 'online', 'online', 'maintenance',
        ];

        $locations = [
            'Dhaka - Gulshan', 'Dhaka - Banani', 'Dhaka - Dhanmondi', 'Dhaka - Mirpur',
            'Dhaka - Uttara', 'Dhaka - Motijheel', 'Dhaka - Mohammadpur', 'Dhaka - Badda',
            'Dhaka - Rampura', 'Dhaka - Khilgaon', 'Dhaka - Lalbagh', 'Dhaka - Savar',
            'Dhaka - Tongi', 'Dhaka - Gabtoli', 'Chittagong - Agrabad', 'Chittagong - Nasirabad',
            'Chittagong - Halishahar', 'Sylhet - Zindabazar', 'Khulna - Sonadanga', 'Rajshahi - Shaheb Bazar',
        ];

        foreach ($defs as $i => $def) {
            $isApi = $i < 14 && $i % 2 === 0;
            $radius = $i >= 14;
            $status = $statuses[$i];
            $octet = 20 + $i;

            DB::table('routers')->updateOrInsert(
                ['ip_address' => $def['ip']],
                [
                    'admin_id' => $def['admin_id'],
                    'name' => $def['name'],
                    'api_port' => '8728',
                    'username' => $isApi ? 'mikrotik' : '',
                    'password' => $isApi ? 'hotspot123' : '',
                    'location' => $locations[$i],
                    'hotspot_interface' => 'ether2',
                    'hotspot_server' => 'hotspot1',
                    'address_pool' => 'dhcp_pool1',
                    'gateway' => $radius ? '192.168.'.$octet.'.1' : null,
                    'dns_server' => $radius ? '8.8.8.8' : null,
                    'dhcp_pool_start' => $radius ? '192.168.'.$octet.'.100' : null,
                    'dhcp_pool_end' => $radius ? '192.168.'.$octet.'.200' : null,
                    'network' => $radius ? '192.168.'.$octet.'.0/24' : null,
                    'dns_name' => 'hs'.($i + 1).'.local',
                    'login_url' => 'http://hotspot.local/login',
                    'mac_address' => $radius ? $this->mac($i + 1) : null,
                    'mac_auth' => $radius && $i % 4 === 0,
                    'trial_enabled' => $i % 3 === 0,
                    'trial_time' => 30,
                    'trial_bandwidth_up' => $i % 3 === 0 ? '5M' : null,
                    'trial_bandwidth_down' => $i % 3 === 0 ? '2M' : null,
                    'idle_timeout' => $i % 3 === 0 ? 30 : null,
                    'session_timeout' => null,
                    'auth_mode' => $isApi ? 'api' : 'radius',
                    'radius_server' => $isApi ? null : 'radius.local',
                    'radius_port' => '1812',
                    'radius_secret' => $isApi ? null : 'testing123',
                    'status' => $status,
                    'last_sync' => $status === 'online' ? $this->ts($i) : null,
                    'system_info' => $status === 'online' ? json_encode([
                        'board-name' => 'CCR1036-8G-2S+',
                        'version' => '7.14.3',
                        'uptime' => (3 + $i).'d '.($i * 3).'h',
                        'cpu-load' => (string) (5 + $i % 20),
                    ]) : null,
                    'total_active_users' => $status === 'online' ? 3 + $i % 7 : 0,
                    'total_registered_users' => 10 + $i * 3,
                    'notes' => 'Seeded demo router',
                    'created_at' => $this->ts(300 + $i * 5),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedHotspotServers(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        $routerIps = [];
        for ($i = 1; $i <= 14; $i++) {
            $routerIps[] = '192.168.'.(19 + $i).'.1';
        }
        for ($i = 1; $i <= 3; $i++) {
            $routerIps[] = '192.168.'.(39 + $i).'.1';
        }
        for ($i = 1; $i <= 3; $i++) {
            $routerIps[] = '192.168.'.(49 + $i).'.1';
        }

        foreach ($routerIps as $i => $ip) {
            $n = str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            $admin = $i < 14 ? $main : ($i < 17 ? $isp1 : $isp2);

            DB::table('hotspot_servers')->insert([
                'admin_id' => $admin,
                'router_id' => $this->id('routers', 'ip_address', $ip),
                'name' => 'hs-'.$n,
                'address' => $ip,
                'interface' => 'ether2',
                'profile' => 'hs-profile-'.($i + 1),
                'status' => ($i + 1) % 7 !== 0,
                'created_at' => $this->ts(280 + $i * 5),
                'updated_at' => $this->ts($i),
            ]);
        }
    }

    protected function seedPackages(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        $defs = [
            // name, type, duration(min), price, speed, profile, up, down, router ip, priority, admin
            ['Silver Monthly', 'monthly', 43200, 500.00, '5M/2M', 'silver-5m', 5120, 2048, '192.168.20.1', 1, $main],
            ['Gold Monthly', 'monthly', 43200, 700.00, '10M/5M', 'gold-10m', 10240, 5120, '192.168.21.1', 2, $main],
            ['Platinum Monthly', 'monthly', 43200, 1000.00, '20M/10M', 'platinum-20m', 20480, 10240, '192.168.22.1', 3, $main],
            ['Daily 5Mbps', 'daily', 1440, 50.00, '5M/2M', 'daily-5m', 5120, 2048, '192.168.23.1', 4, $main],
            ['Weekly 10Mbps', 'weekly', 10080, 250.00, '10M/5M', 'weekly-10m', 10240, 5120, '192.168.24.1', 5, $main],
            ['Hourly 2Mbps', 'timely', 120, 25.00, '2M/1M', 'hourly-2m', 2048, 1024, '192.168.25.1', 6, $main],
            ['1 Hour Surf', 'timely', 60, 15.00, '1M/512k', 'surf-1h', 1024, 512, '192.168.26.1', 7, $main],
            ['Ultra Monthly 50M', 'monthly', 43200, 1500.00, '50M/25M', 'ultra-50m', 51200, 25600, '192.168.27.1', 8, $main],
            ['Night Pack 4H', 'timely', 240, 20.00, '10M/5M', 'night-4h', 10240, 5120, '192.168.28.1', 9, $main],
            ['Fiber Unlimited', 'unlimited', 432000, 2500.00, '100M/50M', 'fiber-unlimited', 102400, 51200, '192.168.29.1', 10, $main],
            ['ISP1 Monthly 10M', 'monthly', 43200, 700.00, '10M/5M', 'isp1-10m', 10240, 5120, '192.168.40.1', 1, $isp1],
            ['ISP2 Monthly 5M', 'monthly', 43200, 550.00, '5M/2M', 'isp2-5m', 5120, 2048, '192.168.50.1', 1, $isp2],
        ];

        $names = array_column($defs, 0);

        foreach ($defs as $i => [$name, $type, $duration, $price, $speed, $profile, $up, $down, $ip, $priority, $admin]) {
            DB::table('packages')->updateOrInsert(
                ['name' => $name],
                [
                    'admin_id' => $admin,
                    'router_id' => $this->id('routers', 'ip_address', $ip),
                    'description' => 'Seeded demo package: '.$name,
                    'type' => $type,
                    'duration_value' => $duration,
                    'duration_hours' => round($duration / 60, 2),
                    'price' => $price,
                    'speed_limit' => $speed,
                    'speed_up' => explode('/', $speed)[0],
                    'speed_down' => explode('/', $speed)[1],
                    'rate_limit_up' => $up,
                    'rate_limit_down' => $down,
                    'data_cap' => null,
                    'user_profile' => $profile,
                    'burst_limit' => null,
                    'burst_threshold' => null,
                    'burst_time' => null,
                    'device_limit' => 3,
                    'priority' => $priority,
                    'status' => true,
                    'total_sold' => 10 + $i * 5,
                    'total_revenue' => (10 + $i * 5) * $price,
                    'created_at' => $this->ts(320 + $i * 4),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedSellingPackages(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        // name, base package name, price, bulk_price, duration(min), device limit, router ip, admin
        $defs = [
            ['Silver Monthly Voucher', 'Silver Monthly', 520.00, 500.00, 43200, 3, '192.168.20.1', $main],
            ['Gold Monthly Voucher', 'Gold Monthly', 730.00, 700.00, 43200, 3, '192.168.21.1', $main],
            ['Platinum Monthly Voucher', 'Platinum Monthly', 1050.00, 1000.00, 43200, 5, '192.168.22.1', $main],
            ['Daily Voucher', 'Daily 5Mbps', 55.00, 50.00, 1440, 1, '192.168.23.1', $main],
            ['Weekly Voucher', 'Weekly 10Mbps', 260.00, 250.00, 10080, 2, '192.168.24.1', $main],
            ['Hourly Voucher', 'Hourly 2Mbps', 30.00, 25.00, 120, 1, '192.168.25.1', $main],
            ['Surf 1H Voucher', '1 Hour Surf', 18.00, 15.00, 60, 1, '192.168.26.1', $main],
            ['Ultra Monthly Voucher', 'Ultra Monthly 50M', 1560.00, 1500.00, 43200, 5, '192.168.27.1', $main],
            ['Night Voucher', 'Night Pack 4H', 22.00, 20.00, 240, 1, '192.168.28.1', $main],
            ['Fiber Unlimited Voucher', 'Fiber Unlimited', 2600.00, 2500.00, 432000, 10, '192.168.29.1', $main],
            ['Silver Bulk 50', 'Silver Monthly', 24000.00, 23000.00, 43200, 3, '192.168.20.1', $main],
            ['Gold Bulk 50', 'Gold Monthly', 34000.00, 33000.00, 43200, 3, '192.168.21.1', $main],
            ['Daily Bulk 100', 'Daily 5Mbps', 4800.00, 4600.00, 1440, 1, '192.168.23.1', $main],
            ['Weekly Bulk 50', 'Weekly 10Mbps', 12000.00, 11500.00, 10080, 2, '192.168.24.1', $main],
            ['Hourly Bulk 200', 'Hourly 2Mbps', 4800.00, 4500.00, 120, 1, '192.168.25.1', $main],
            ['Night Bulk 100', 'Night Pack 4H', 1800.00, 1700.00, 240, 1, '192.168.28.1', $main],
            ['ISP1 Monthly Voucher', 'ISP1 Monthly 10M', 720.00, 700.00, 43200, 3, '192.168.40.1', $isp1],
            ['ISP1 Daily Voucher', 'ISP1 Monthly 10M', 55.00, 50.00, 1440, 1, '192.168.40.1', $isp1],
            ['ISP2 Monthly Voucher', 'ISP2 Monthly 5M', 570.00, 550.00, 43200, 3, '192.168.50.1', $isp2],
            ['ISP2 Weekly Voucher', 'ISP2 Monthly 5M', 140.00, 135.00, 10080, 2, '192.168.50.1', $isp2],
        ];

        foreach ($defs as $i => [$name, $baseName, $price, $bulk, $duration, $devices, $ip, $admin]) {
            $n = str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            $active = ! in_array($i + 1, [10, 20], true);
            DB::table('selling_packages')->updateOrInsert(
                ['slug' => 'sp-'.$n],
                [
                    'admin_id' => $admin,
                    'router_id' => $this->id('routers', 'ip_address', $ip),
                    'base_package_id' => $this->id('packages', 'name', $baseName),
                    'name' => $name,
                    'description' => 'Seeded demo selling package: '.$name,
                    'price' => $price,
                    'bulk_price' => $bulk,
                    'duration_value' => $duration,
                    'device_limit' => $devices,
                    'status' => $active,
                    'total_sold' => $active ? 5 + $i * 3 : 0,
                    'total_revenue' => $active ? (5 + $i * 3) * $price : 0,
                    'created_at' => $this->ts(260 + $i * 4),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedClients(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        $names = [
            'Rahim Uddin', 'Karim Mia', 'Rashida Begum', 'Sajid Khan', 'Nusrat Jahan',
            'Fahim Rahman', 'Tanjila Akter', 'Habibur Rahman', 'Shahin Alam', 'Mim Islam',
            'Rafi Ahmed', 'Sumaiya Yasmin', 'Arif Chowdhury', 'Liza Sultana', 'Nazmul Hasan',
            'Farhana Karim', 'Tanvir Hossain', 'Sadia Afrin', 'Imran Kabir', 'Oyshi Rahman',
        ];

        $registeredBy = ['admin', 'admin', 'admin', 'admin', 'admin', 'admin', 'admin', 'admin', 'admin', 'admin', 'voucher', 'voucher', 'voucher', 'voucher', 'voucher', 'self', 'self', 'self', 'self_registration', 'self_registration'];

        $statuses = [
            'active', 'active', 'active', 'inactive', 'active', 'active', 'active', 'active',
            'suspended', 'active', 'active', 'expired', 'active', 'active', 'active', 'active',
            'active', 'active', 'active', 'active',
        ];

        // package name, router ip, selling package slug, admin per client
        $assign = [];
        $adminPkgs = ['Silver Monthly', 'Gold Monthly', 'Platinum Monthly', 'Daily 5Mbps', 'Weekly 10Mbps', 'Hourly 2Mbps', '1 Hour Surf', 'Ultra Monthly 50M', 'Night Pack 4H', 'Fiber Unlimited'];
        $adminIps = ['192.168.20.1', '192.168.21.1', '192.168.22.1', '192.168.23.1', '192.168.24.1', '192.168.25.1', '192.168.26.1', '192.168.27.1', '192.168.28.1', '192.168.29.1'];
        for ($i = 1; $i <= 16; $i++) {
            $k = ($i - 1) % 10;
            $assign[$i] = [$adminPkgs[$k], $adminIps[$k], 'sp-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), $main];
        }
        $assign[17] = ['ISP1 Monthly 10M', '192.168.40.1', 'sp-017', $isp1];
        $assign[18] = ['ISP1 Monthly 10M', '192.168.40.1', 'sp-018', $isp1];
        $assign[19] = ['ISP2 Monthly 5M', '192.168.50.1', 'sp-019', $isp2];
        $assign[20] = ['ISP2 Monthly 5M', '192.168.50.1', 'sp-020', $isp2];

        foreach ($names as $i => $fullName) {
            $n = $i + 1;
            $username = 'usr'.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            [$pkgName, $routerIp, $spSlug, $admin] = $assign[$n];

            $status = $statuses[$i];
            $isActive = $status === 'active';
            $expireAt = $status === 'active' ? now()->addDays(30)->format('Y-m-d H:i:s') : ($status === 'expired' ? $this->ts(5) : null);
            $billingDate = $isActive ? $this->d(0) : null;

            DB::table('clients')->updateOrInsert(
                ['username' => $username],
                [
                    'admin_id' => $admin,
                    'client_id' => 'CLI-'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
                    'password' => Hash::make('client123'),
                    'full_name' => $fullName,
                    'phone' => sprintf('017%07d', 2000000 + $n),
                    'email' => 'client'.$n.'@example.com',
                    'photo' => null,
                    'nid' => $n <= 8 ? (string) ($n * 111111111) : null,
                    'nid_photo' => null,
                    'mac_address' => $this->mac($n),
                    'package_id' => $this->id('packages', 'name', $pkgName),
                    'selling_package_id' => $this->id('selling_packages', 'slug', $spSlug),
                    'router_id' => $this->id('routers', 'ip_address', $routerIp),
                    'hotspot_server' => $n % 4 === 0 ? 'hotspot1' : null,
                    'registered_by' => $registeredBy[$i],
                    'registration_ip' => '10.10.'.($n % 250).'.'.($n % 200 + 1),
                    'status' => $status,
                    'voucher_id' => null,
                    'speed_profile' => $this->profileFor($pkgName),
                    'expire_at' => $expireAt,
                    'billing_date' => $billingDate,
                    'last_login' => $isActive ? $this->ts(($n * 2) % 20) : null,
                    'total_usage' => $n * 250 * 1024 * 1024,
                    'balance' => $n % 5 === 0 ? 50.0 + $n : 0.00,
                    'is_active' => $isActive,
                    'mikrotik_bound' => $isActive && $n % 2 === 0,
                    'notes' => 'Seeded demo client',
                    'created_at' => $this->ts(240 + $n * 6),
                    'updated_at' => $this->ts($n),
                ]
            );
        }
    }

    private function profileFor(string $packageName): ?string
    {
        $profiles = [
            'Silver Monthly' => 'silver-5m',
            'Gold Monthly' => 'gold-10m',
            'Platinum Monthly' => 'platinum-20m',
            'Daily 5Mbps' => 'daily-5m',
            'Weekly 10Mbps' => 'weekly-10m',
            'Hourly 2Mbps' => 'hourly-2m',
            '1 Hour Surf' => 'surf-1h',
            'Ultra Monthly 50M' => 'ultra-50m',
            'Night Pack 4H' => 'night-4h',
            'Fiber Unlimited' => 'fiber-unlimited',
            'ISP1 Monthly 10M' => 'isp1-10m',
            'ISP2 Monthly 5M' => 'isp2-5m',
        ];

        return $profiles[$packageName] ?? null;
    }

    protected function seedRadiusUsers(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $username = 'usr'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $client = DB::table('clients')->where('username', $username)->first();

            DB::table('radius_users')->updateOrInsert(
                ['username' => $username],
                [
                    'client_id' => $client->id,
                    'password' => $client->password,
                    'mac_address' => $client->mac_address,
                    'nas_ip_address' => DB::table('routers')->where('id', $client->router_id)->value('ip_address'),
                    'framed_ip_address' => '10.20.0.'.($i + 1),
                    'service_type' => 'Framed-User',
                    'fwd_protocol' => 'WPA',
                    'max_simultaneous' => 2,
                    'expiration' => $client->expire_at,
                    'reply_message' => null,
                    'status' => (bool) $client->is_active,
                    'created_at' => $this->ts(230 + $i * 6),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedVouchers(): void
    {
        $future = now()->addDays(90)->format('Y-m-d H:i:s');

        for ($i = 1; $i <= 20; $i++) {
            $sp = DB::table('selling_packages')->where('slug', 'sp-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT))->first();

            $status = match (true) {
                $i <= 10 => 'available',
                $i <= 15 => 'used',
                $i <= 18 => 'expired',
                default => 'disabled',
            };
            $expiresAt = in_array($status, ['available', 'used'], true) ? $future : $this->ts(15);
            $priceType = $i <= 10 ? 'regular' : ($i <= 16 ? 'wholesale' : 'retail');
            $printed = $i % 3 === 0;

            DB::table('vouchers')->updateOrInsert(
                ['voucher_code' => 'VCH-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)],
                [
                    'admin_id' => $sp->admin_id,
                    'scratch_code' => 'SCR-'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                    'package_id' => $sp->base_package_id,
                    'selling_package_id' => $sp->id,
                    'router_id' => $sp->router_id,
                    'batch_id' => (int) now()->subDays(($i - 1) % 3 * 15)->format('Ymd'),
                    'price' => (float) $sp->price,
                    'bulk_price' => $sp->bulk_price,
                    'price_type' => $priceType,
                    'status' => $status,
                    'used_by' => $status === 'used' ? $this->id('clients', 'username', 'usr'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)) : null,
                    'used_at' => $status === 'used' ? $this->ts(3) : null,
                    'expires_at' => $expiresAt,
                    'printed' => $printed,
                    'print_count' => $printed ? ($status === 'used' ? 1 : 2) : 0,
                    'created_by' => $sp->admin_id,
                    'notes' => 'Seeded demo voucher',
                    'created_at' => $this->ts(200 + $i * 5),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedHotspotActives(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $username = 'usr'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $client = DB::table('clients')->where('username', $username)->first();

            DB::table('hotspot_actives')->insert([
                'client_id' => $client->id,
                'router_id' => $client->router_id,
                'username' => $username,
                'ip_address' => '10.10.1.'.$i,
                'mac_address' => $client->mac_address,
                'uptime' => sprintf('%dh %02dm', $i % 12, ($i * 13) % 60),
                'bytes_in' => (50 + $i * 2) * 1024 * 1024,
                'bytes_out' => (10 + $i) * 1024 * 1024,
                'session_id' => 'SES-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                'server_name' => 'hotspot1',
                'started_at' => $this->ts(($i - 1) % 7),
            ]);
        }
    }

    protected function seedTransactions(): void
    {
        $types = [
            'recharge', 'package_purchase', 'package_purchase', 'recharge', 'voucher_purchase',
            'package_purchase', 'recharge', 'voucher_purchase', 'package_purchase', 'adjustment',
            'recharge', 'package_purchase', 'voucher_purchase', 'recharge', 'package_purchase',
            'refund', 'voucher_purchase', 'self_registration', 'package_purchase', 'self_registration',
        ];

        $methods = ['bkash', 'nagad', 'manual', 'rocket', 'voucher', 'cash', 'card', 'dgepay', 'eps', 'paystation'];

        for ($i = 1; $i <= 20; $i++) {
            $username = 'usr'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $client = DB::table('clients')->where('username', $username)->first();
            $type = $types[$i - 1];
            $method = $methods[($i - 1) % 10];

            $voucherId = in_array($type, ['voucher_purchase', 'self_registration'], true) ? $this->id('vouchers', 'voucher_code', 'VCH-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)) : null;
            $spId = $voucherId ? DB::table('vouchers')->where('id', $voucherId)->value('selling_package_id') : null;

            $amount = match ($type) {
                'voucher_purchase', 'self_registration' => (float) DB::table('vouchers')->where('id', $voucherId)->value('price'),
                'package_purchase' => (float) DB::table('packages')->where('id', $client->package_id)->value('price'),
                'recharge' => [200.00, 300.00, 500.00][($i - 1) % 3],
                'adjustment' => 50.00,
                'refund' => 100.00,
            };
            $fee = in_array($method, ['manual', 'cash', 'voucher'], true) ? 0.0 : round($amount * 0.01, 2);

            $status = match (true) {
                $i === 16 => 'refunded',
                in_array($i, [4, 8, 17], true) => 'pending',
                in_array($i, [11, 13], true) => 'failed',
                default => 'completed',
            };

            $gatewayResponse = in_array($method, ['dgepay', 'eps', 'paystation'], true)
                ? json_encode(['status' => 'success', 'transaction_reference' => 'GTW-'.str_pad((string) (1000 + $i), 4, '0', STR_PAD_LEFT)])
                : null;

            DB::table('transactions')->updateOrInsert(
                ['transaction_id' => 'TXN-'.str_pad((string) $i, 4, '0', STR_PAD_LEFT)],
                [
                    'admin_id' => $client->admin_id,
                    'client_id' => $client->id,
                    'type' => $type,
                    'method' => $method,
                    'amount' => $amount,
                    'fee' => $fee,
                    'net_amount' => round($amount - $fee, 2),
                    'package_id' => in_array($type, ['package_purchase', 'recharge'], true) ? $client->package_id : null,
                    'selling_package_id' => $spId,
                    'voucher_id' => $voucherId,
                    'payment_ref' => 'REF-'.str_pad((string) (100000 + $i), 6, '0', STR_PAD_LEFT),
                    'sender_number' => in_array($method, ['bkash', 'nagad', 'rocket'], true) ? sprintf('017%07d', 3000000 + $i) : null,
                    'receiver_number' => in_array($method, ['bkash', 'nagad', 'rocket'], true) ? '01700000000' : null,
                    'status' => $status,
                    'notes' => 'Seeded demo transaction',
                    'processed_by' => $client->admin_id,
                    'gateway_response' => $gatewayResponse,
                    'created_at' => $this->ts(($i - 1) * 9),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedExpenseCategories(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        $defs = [
            [$main, 'Internet Bandwidth'],
            [$main, 'Electricity'],
            [$main, 'Staff Salary'],
            [$main, 'Equipment Rental'],
            [$main, 'Marketing & Ads'],
            [$main, 'Office Rent'],
            [$main, 'Office Supplies'],
            [$main, 'Transportation'],
            [$main, 'Repair & Maintenance'],
            [$main, 'Software Subscription'],
            [$main, 'Bank Charges'],
            [$main, 'Taxes & VAT'],
            [$main, 'Agent Commission'],
            [$main, 'Refreshments'],
            [$isp1, 'ISP1 Bandwidth Cost'],
            [$isp1, 'ISP1 Electricity'],
            [$isp1, 'ISP1 Staff Salary'],
            [$isp2, 'ISP2 Bandwidth Cost'],
            [$isp2, 'ISP2 Rent'],
            [$isp2, 'ISP2 Marketing'],
        ];

        foreach ($defs as $i => [$admin, $name]) {
            DB::table('expense_categories')->updateOrInsert(
                ['name' => $name],
                [
                    'admin_id' => $admin,
                    'created_at' => $this->ts(300 + $i * 5),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedExpenses(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        $amounts = [45000, 12000, 60000, 15000, 8000, 20000, 5000, 6000, 9000, 4000, 1200, 15000, 3000, 3500, 38000, 9000, 45000, 42000, 18000, 6500];

        for ($i = 1; $i <= 20; $i++) {
            $admin = $i <= 14 ? $main : ($i <= 17 ? $isp1 : $isp2);
            $category = DB::table('expense_categories')->where('admin_id', $admin)->orderBy('id')->offset(($i - 1) % DB::table('expense_categories')->where('admin_id', $admin)->count())->value('id');

            DB::table('expenses')->insert([
                'admin_id' => $admin,
                'category_id' => $category,
                'amount' => $amounts[$i - 1],
                'remark' => 'SEED-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
                'expense_date' => $this->d(($i - 1) * 14),
                'created_by' => $admin,
                'created_at' => $this->ts(($i - 1) * 14),
                'updated_at' => $this->ts($i),
            ]);
        }
    }

    protected function seedLandings(): void
    {
        $admins = DB::table('admins')->orderBy('id')->get(['id', 'username']);

        foreach ($admins as $i => $admin) {
            $n = $i + 1;
            $active = $admin->username !== 'isp14';
            DB::table('self_registration_landings')->updateOrInsert(
                ['slug' => 'lnd-'.str_pad((string) $n, 3, '0', STR_PAD_LEFT)],
                [
                    'admin_id' => $admin->id,
                    'page_name' => $admin->username === 'admin' ? 'WiFi Self Registration' : $admin->username.' WiFi Sign Up',
                    'support_phone' => '01700000000',
                    'guide_text' => 'Connect to the WiFi network, then open your browser and enter your credentials on the landing page.',
                    'guide_video_url' => null,
                    'logo_path' => null,
                    'require_otp' => true,
                    'status' => $active,
                    'created_at' => $this->ts(180 + $n * 3),
                    'updated_at' => $this->ts($n),
                ]
            );
        }
    }

    protected function seedMacUnlockLogs(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $username = 'usr'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $client = DB::table('clients')->where('username', $username)->first();
            $router = DB::table('routers')->where('id', $client->router_id)->first();

            $status = match (true) {
                $i % 7 === 0 => 'blocked',
                $i % 11 === 0 => 'failed',
                default => 'success',
            };

            DB::table('mac_unlock_logs')->insert([
                'admin_id' => $client->admin_id,
                'client_id' => $client->id,
                'phone' => $client->phone,
                'old_mac' => $this->mac($i + 100),
                'new_mac' => $client->mac_address,
                'ip_address' => '10.99.0.'.$i,
                'verification_method' => $i % 3 === 0 ? 'otp' : 'none',
                'router_id' => $router->id,
                'radius_server' => $router->radius_server,
                'status' => $status,
                'failure_reason' => $status === 'success' ? null : ($status === 'blocked' ? 'Too many attempts' : 'MAC mismatch'),
                'created_at' => $this->ts($i * 2),
                'updated_at' => $this->ts($i),
            ]);
        }
    }

    protected function seedActivityLogs(): void
    {
        $main = $this->adminId('admin');
        $isp1 = $this->adminId('isp01');
        $isp2 = $this->adminId('isp02');

        $actions = [
            'user.login', 'router.sync', 'package.created', 'voucher.batch', 'client.created',
            'voucher.used', 'expense.created', 'user.logout', 'router.sync', 'package.updated',
            'voucher.used', 'client.updated', 'expense.created', 'user.login', 'router.sync',
            'voucher.batch', 'client.created', 'user.login', 'router.sync', 'user.login',
        ];

        foreach ($actions as $i => $action) {
            $n = $i + 1;
            $user = $n === 19 ? $isp1 : ($n === 20 ? $isp2 : $main);

            DB::table('activity_logs')->insert([
                'user_id' => $user,
                'user_type' => 'admin',
                'action' => $action,
                'description' => 'SEED '.$action.' #'.str_pad((string) $n, 3, '0', STR_PAD_LEFT),
                'ip_address' => '192.168.1.'.($n + 10),
                'metadata' => json_encode(['source' => 'seeder']),
                'created_at' => $this->ts(($n - 1) * 12),
                'updated_at' => $this->ts($n),
            ]);
        }
    }

    protected function seedSettings(): void
    {
        $rows = [
            ['timezone', 'Asia/Dhaka', 'general'],
            ['date_format', 'd M Y', 'general'],
            ['support_phone', '01700000000', 'general'],
            ['support_email', 'support@hotspot.local', 'general'],
            ['site_name', 'My ISP Hotspot', 'general'],
            ['contact_email', 'info@hotspot.local', 'general'],
            ['currency_position', 'left', 'payment'],
            ['sms_provider_url', 'https://sms-provider.example.com/send', 'sms'],
            ['sms_provider_api_key', 'sms-test-key-0001', 'sms'],
            ['sms_sender_id', 'HOTSPOT', 'sms'],
            ['mac_unlock_enabled', 'true', 'mac_unlock'],
            ['mac_unlock_require_otp', 'true', 'mac_unlock'],
            ['mac_unlock_max_per_day', '3', 'mac_unlock'],
            ['mac_unlock_rate_limit_per_minute', '5', 'mac_unlock'],
            ['mac_unlock_audit_enabled', 'true', 'mac_unlock'],
        ];

        foreach ($rows as $i => [$key, $value, $group]) {
            DB::table('settings')->updateOrInsert(
                ['key' => $key],
                [
                    'value' => $value,
                    'group' => $group,
                    'created_at' => $this->ts(200 + $i * 5),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedLoginPages(): void
    {
        $rows = [
            ['logo_image', '/images/logo.png', 'image'],
            ['custom_css', '', 'html'],
            ['show_logo', 'true', 'boolean'],
            ['language', 'en', 'select'],
            ['banner_text', 'Fast & Secure Internet', 'text'],
            ['login_button_text', 'Connect', 'text'],
            ['terms_text', 'By connecting you agree to our fair usage policy.', 'text'],
            ['privacy_text', 'Your data is protected.', 'text'],
            ['support_phone', '01700000000', 'text'],
        ];

        foreach ($rows as $i => [$field, $value, $type]) {
            DB::table('login_pages')->updateOrInsert(
                ['field_name' => $field],
                [
                    'field_value' => $value,
                    'field_type' => $type,
                    'created_at' => $this->ts(180 + $i * 5),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }

    protected function seedPaymentGateways(): void
    {
        $defs = [
            ['DG E-Pay', 'dgepay', 1.2],
            ['EPS', 'eps', 1.5],
            ['PayStation', 'paystation', 1.0],
            ['SSLCommerz', 'sslcommerz', 2.0],
            ['Aamarpay', 'aamarpay', 1.8],
            ['Shurjopay', 'shurjopay', 1.6],
            ['PortWallet', 'portwallet', 1.4],
            ['Moneybag', 'moneybag', 1.0],
            ['Bank Transfer', 'banktransfer', 0.0],
            ['Credit Card', 'cardgateway', 2.5],
            ['UPay', 'upay', 1.1],
            ['Tap', 'tap', 1.3],
            ['OK Wallet', 'okwallet', 1.0],
            ['iPay', 'ipay', 1.5],
            ['BRAC Pay', 'bracpay', 1.2],
            ['DBBL NexusPay', 'dbblpay', 1.7],
        ];

        foreach ($defs as $i => [$name, $slug, $fee]) {
            DB::table('payment_gateways')->updateOrInsert(
                ['slug' => $slug],
                [
                    'name' => $name,
                    'merchant_id' => 'MER-'.strtoupper($slug).str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'merchant_key' => 'KEY-'.strtoupper($slug).str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'api_url' => 'https://sandbox.'.$slug.'.example.com/v1',
                    'callback_url' => '',
                    'fee_percent' => $fee,
                    'fee_fixed' => 0.00,
                    'min_amount' => 10.00,
                    'max_amount' => 100000.00,
                    'status' => ($i + 1) % 9 !== 0,
                    'config_data' => json_encode(['sandbox' => true]),
                    'created_at' => $this->ts(160 + $i * 5),
                    'updated_at' => $this->ts($i),
                ]
            );
        }
    }
}
