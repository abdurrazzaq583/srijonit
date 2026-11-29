<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\VpnSetting;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class ImportTest extends TestCase
{
    public function test_import_endpoint_creates_accounts_via_real_router(): void
    {
        $user = User::where('email', 'admin@vpnmaster.local')->firstOrFail();
        $this->actingAs($user);

        VpnSetting::setValue('server_host', '130.94.54.182');
        VpnSetting::setValue('server_port', '8728');
        VpnSetting::setValue('server_user', 'admin');
        VpnSetting::setValue('server_password', 'admin@Yupsis@2026');

        $path = 'C:\Users\HJ\AppData\Local\Temp\opencode\import_assign.xlsx';
        $file = new UploadedFile($path, 'import_assign.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $response = $this->post('/import', ['file' => $file]);

        $response->assertSessionHas('success');
        $this->assertDatabaseHas('vpn_accounts', ['name' => 'IMP_ASSIGN']);
        $this->assertDatabaseHas('vpn_accounts', [
            'name' => 'IMP_ASSIGN',
            'company_name' => 'Torongo Software',
            'proprietor_name' => 'Sujon',
            'phone' => '01912345678',
        ]);
    }
}