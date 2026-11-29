<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();
$app->instance('request', Illuminate\Http\Request::create('/', 'GET'));

use App\Models\Admin;
use App\Models\Reseller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

echo 'resellers in DB: '.Reseller::count()."\n";

foreach (Admin::all() as $admin) {
    $perms = $admin->permissions ?? null;
    $modules = is_array($perms) ? ($perms['modules'] ?? []) : [];
    echo 'admin #'.$admin->id.' '.$admin->email.' canModule(resellers)='.var_export($admin->canModule('resellers'), true)
        .' modules='.json_encode($modules)."\n";
}

$admin = Admin::query()->orderBy('id')->first();

if (! $admin) {
    exit(1);
}

Auth::guard('admin')->setUser($admin);

$request = Illuminate\Http\Request::create('/admin/dashboard', 'GET');
$response = $kernel->handle($request);
$html = (string) $response->getContent();

echo 'dashboard status: '.$response->getStatusCode()."\n";
echo 'contains "Reseller Recharges": '.(str_contains($html, 'Reseller Recharges') ? 'YES' : 'NO')."\n";
echo 'contains "Reseller Tickets": '.(str_contains($html, 'Reseller Tickets') ? 'YES' : 'NO')."\n";
echo 'contains "Access Points": '.(str_contains($html, 'Access Points') ? 'YES' : 'NO')."\n";
echo 'nav partials used: ';
preg_match_all('/layouts\.[a-z\-]+/', $html, $m);
echo json_encode(array_values(array_unique($m[0])))."\n";

$request2 = Illuminate\Http\Request::create('/admin/reseller-recharges', 'GET');
$response2 = $kernel->handle($request2);
echo '/admin/reseller-recharges => '.$response2->getStatusCode()."\n";
