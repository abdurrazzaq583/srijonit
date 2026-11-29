<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SeedDemoPppoeClientsCommand extends Command
{
    protected $signature = 'pppoe:seed-demo-clients {admin=2} {--count=50}';

    protected $description = 'Create clearly marked PPPoE client and Zone/Sub Zone/Pole Box preview data.';

    private const AREAS = [
        'Dhanmondi', 'Mirpur', 'Uttara', 'Mohammadpur', 'Gulshan',
        'Badda', 'Jatrabari', 'Keraniganj', 'Savar', 'Tongi',
    ];

    public function handle(): int
    {
        $adminId = (int) $this->argument('admin');
        $targetCount = max(1, min(500, (int) $this->option('count')));

        if (! DB::table('admins')->where('id', $adminId)->exists()) {
            $this->components->error("Admin {$adminId} was not found.");

            return self::FAILURE;
        }

        $router = DB::table('routers')->where('admin_id', $adminId)->orderBy('id')->first();
        if (! $router) {
            $this->components->error('Add a router before creating PPPoE client preview rows.');

            return self::FAILURE;
        }

        $profile = DB::table('ppp_profiles')
            ->where('router_id', $router->id)
            ->orderByRaw("CASE WHEN name = '5mb' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->first();

        $now = now();
        $areas = [];
        $locations = [];

        foreach (self::AREAS as $areaIndex => $area) {
            $zoneName = 'DEMO - '.$area;
            $zoneId = DB::table('zones')
                ->where('admin_id', $adminId)
                ->where('branch_id', $router->branch_id)
                ->where('name', $zoneName)
                ->value('id');

            if (! $zoneId) {
                $zoneId = DB::table('zones')->insertGetId([
                    'admin_id' => $adminId,
                    'branch_id' => $router->branch_id,
                    'name' => $zoneName,
                    'remarks' => 'DEMO SAMPLE ZONE - preview data only',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $areas[$areaIndex] = ['id' => $zoneId, 'name' => $area, 'subzones' => []];

            foreach (range(1, 5) as $subzoneNumber) {
                $subzoneName = 'DEMO - '.$area.' Sub Zone '.str_pad((string) $subzoneNumber, 2, '0', STR_PAD_LEFT);
                $subzoneId = DB::table('subzones')
                    ->where('admin_id', $adminId)
                    ->where('branch_id', $router->branch_id)
                    ->where('zone_id', $zoneId)
                    ->where('name', $subzoneName)
                    ->value('id');

                if (! $subzoneId) {
                    $subzoneId = DB::table('subzones')->insertGetId([
                        'admin_id' => $adminId,
                        'branch_id' => $router->branch_id,
                        'zone_id' => $zoneId,
                        'name' => $subzoneName,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $areas[$areaIndex]['subzones'][$subzoneNumber - 1] = [
                    'id' => $subzoneId,
                    'name' => 'Sub Zone '.str_pad((string) $subzoneNumber, 2, '0', STR_PAD_LEFT),
                    'boxes' => [],
                ];

                foreach (range(1, 5) as $boxNumber) {
                    $boxName = 'DEMO - Pole Box '.str_pad((string) $boxNumber, 2, '0', STR_PAD_LEFT);
                    $boxId = DB::table('zone_boxes')
                        ->where('admin_id', $adminId)
                        ->where('branch_id', $router->branch_id)
                        ->where('zone_id', $zoneId)
                        ->where('subzone_id', $subzoneId)
                        ->where('name', $boxName)
                        ->value('id');

                    if (! $boxId) {
                        $boxId = DB::table('zone_boxes')->insertGetId([
                            'admin_id' => $adminId,
                            'branch_id' => $router->branch_id,
                            'zone_id' => $zoneId,
                            'subzone_id' => $subzoneId,
                            'name' => $boxName,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }

                    $box = [
                        'id' => $boxId,
                        'name' => 'Pole Box '.str_pad((string) $boxNumber, 2, '0', STR_PAD_LEFT),
                    ];
                    $areas[$areaIndex]['subzones'][$subzoneNumber - 1]['boxes'][] = $box;
                    $locations[] = [
                        'zone_id' => $zoneId,
                        'subzone_id' => $subzoneId,
                        'box_id' => $boxId,
                        'area' => $area,
                        'subzone' => $areas[$areaIndex]['subzones'][$subzoneNumber - 1]['name'],
                    ];
                }
            }
        }

        $legacyRows = DB::table('pppoe_users')
            ->where('admin_id', $adminId)
            ->whereNull('zone_id')
            ->orderBy('id')
            ->get(['id']);

        foreach ($legacyRows as $index => $row) {
            $location = $locations[$index % count($locations)];
            DB::table('pppoe_users')->where('id', $row->id)->update([
                'zone_id' => $location['zone_id'],
                'subzone_id' => $location['subzone_id'],
                'box_id' => $location['box_id'],
                'updated_at' => $now,
            ]);
        }

        $created = 0;
        foreach (range(1, $targetCount) as $number) {
            $sequence = str_pad((string) $number, 4, '0', STR_PAD_LEFT);
            $username = 'DEMO-PPOE-'.$sequence;
            $clientId = 'DEMO-CL-'.$sequence;

            if (DB::table('pppoe_users')->where('username', $username)->exists()
                || DB::table('pppoe_users')->where('software_client_id', $clientId)->exists()) {
                continue;
            }

            $location = $locations[(($number - 1) * 5) % count($locations)];
            $fakePassword = 'DEMO-PASS-'.$sequence;
            $phone = '+880-0000-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
            $activationDate = $now->copy()->subDays(($number - 1) % 25)->toDateString();
            $routerProfile = $profile?->name ?? 'default';

            DB::table('pppoe_users')->insert([
                'admin_id' => $adminId,
                'router_id' => $router->id,
                'profile_id' => $profile?->id,
                'mikrotik_id' => null,
                'username' => $username,
                'password' => Crypt::encryptString($fakePassword),
                'profile' => $routerProfile,
                'profile_alias' => 'DEMO '.strtoupper($routerProfile),
                'local_address' => '192.0.2.1',
                'remote_address' => '192.0.2.'.(100 + (($number - 1) % 100)),
                'caller_id' => sprintf('02:00:00:00:%02X:%02X', intdiv($number, 256), $number % 256),
                'comment' => 'DEMO SAMPLE ONLY - NOT PROVISIONED',
                'service' => 'pppoe',
                'is_disabled' => false,
                'is_demo' => true,
                'client_name' => 'Demo Subscriber '.$sequence,
                'phone_number' => $phone,
                'whatsapp_number' => $phone,
                'email' => 'demo-'.$sequence.'@example.com',
                'flat_level' => 'Flat '.(1 + (($number - 1) % 12)).'A',
                'house_road' => 'House '.(1 + (($number - 1) % 99)).', Road '.str_pad((string) (1 + (($number - 1) % 20)), 2, '0', STR_PAD_LEFT),
                'division' => 'Dhaka',
                'district' => 'Dhaka',
                'thana' => $location['area'],
                'post_office' => 'Dhaka GPO',
                'address' => 'DEMO SAMPLE, '.$location['subzone'].', '.$location['area'].', Dhaka',
                'father_name' => 'Demo Guardian '.$sequence,
                'mother_name' => 'Demo Parent '.$sequence,
                'dob' => $now->copy()->subYears(22 + ($number % 28))->subDays($number)->toDateString(),
                'profession' => ['Service Holder', 'Business', 'Student', 'Teacher'][$number % 4],
                'nationality' => 'Bangladeshi (Demo)',
                'id_type' => 'NID',
                'nid_number' => 'DEMO-NID-'.$sequence,
                'reference_name' => 'Demo Reference '.$sequence,
                'reference_phone' => '+880-0000-'.str_pad((string) (900000 + $number), 6, '0', STR_PAD_LEFT),
                'btrc_category' => 'Broadband_Wired',
                'allocated_ip' => '198.51.100.'.(1 + (($number - 1) % 250)),
                'signature_file' => null,
                'client_photo' => null,
                'nid_front' => null,
                'nid_back' => null,
                'zone_id' => $location['zone_id'],
                'subzone_id' => $location['subzone_id'],
                'box_id' => $location['box_id'],
                'software_client_id' => $clientId,
                'activation_date' => $activationDate,
                'billing_type' => 'fulled',
                'billing_day' => 1,
                'monthly_bill' => 500 + (($number - 1) % 6) * 100,
                'user_type' => $number % 10 === 0 ? 'Corporate' : 'Home User',
                'automatic' => true,
                'extended_date' => $now->copy()->addDays(1 + ($number % 30))->toDateString(),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $created++;
        }

        $this->components->info(sprintf(
            'Prepared 10 demo Zones, 50 Sub Zones, 250 Pole Boxes; filled %d existing PPPoE client locations and added %d demo clients for admin %d.',
            $legacyRows->count(),
            $created,
            $adminId,
        ));

        return self::SUCCESS;
    }
}
