<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\Voucher;
use App\Services\HotspotService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class VoucherLoginController extends Controller
{
    private HotspotService $hotspotService;

    public function __construct(HotspotService $hotspotService)
    {
        $this->hotspotService = $hotspotService;
    }

    public function show(): View
    {
        return view('client.voucher-login.show');
    }

    public function redeem(Request $request): View
    {
        $request->validate([
            'phone' => ['required', 'string', 'regex:/^01[3-9][0-9]{8}$/'],
            'voucher_code' => 'required|string|max:20',
        ]);

        $phone = $request->input('phone');
        $code = strtoupper(trim($request->input('voucher_code')));

        $voucher = Voucher::where('voucher_code', $code)
            ->orWhere('scratch_code', $code)
            ->with(['package', 'sellingPackage.basePackage', 'router'])
            ->first();

        if (! $voucher) {
            return view('client.voucher-login.show')->with('error', 'Invalid voucher code.');
        }

        if ($voucher->status !== 'available' || $voucher->isUsed()) {
            return view('client.voucher-login.show')->with('error', 'Voucher already used.');
        }

        if ($voucher->isExpired()) {
            $voucher->update(['status' => 'expired']);

            return view('client.voucher-login.show')->with('error', 'Voucher has expired.');
        }

        $sellingPackage = $voucher->sellingPackage;
        $package = $sellingPackage?->basePackage ?? $voucher->package;

        if (! $package) {
            return view('client.voucher-login.show')->with('error', 'Voucher package not found.');
        }

        if (! $voucher->router_id) {
            return view('client.voucher-login.show')->with('error', 'No router assigned to this voucher.');
        }

        $username = $this->uniqueUsername($phone);
        $password = $phone;

        $expireAt = now()->addMinutes($sellingPackage?->duration_value ?? $package->duration_value ?? 1440);

        $client = Client::create([
            'admin_id' => $voucher->admin_id,
            'username' => $username,
            'password' => $password,
            'full_name' => 'Voucher '.$phone,
            'phone' => $phone,
            'registered_by' => 'voucher',
            'status' => 'active',
            'selling_package_id' => $sellingPackage?->id,
            'package_id' => $package->id,
            'router_id' => $voucher->router_id,
            'hotspot_server' => $sellingPackage?->router?->hotspot_server ?? $voucher->router?->hotspot_server ?? '',
            'speed_profile' => $package->user_profile,
            'voucher_id' => $voucher->id,
            'expire_at' => $expireAt,
            'is_active' => true,
        ]);

        $voucher->update([
            'status' => 'used',
            'used_by' => $client->id,
            'used_at' => now(),
        ]);

        $package->increment('total_sold');
        $package->increment('total_revenue', $voucher->price);

        if ($sellingPackage) {
            $sellingPackage->increment('total_sold');
            $sellingPackage->increment('total_revenue', $voucher->price);
        }

        $router = $voucher->router;
        $provisioned = false;
        $provisionError = null;

        if (! $router) {
            $provisionError = 'No router assigned to this voucher.';
        } elseif ($router->status !== 'online') {
            $provisionError = 'Router is offline. Please try again later.';
        } else {
            $result = $this->hotspotService->processHotspotLogin($client->id, $router->id, $password);
            $provisioned = ! empty($result['success']);
            if (! $provisioned) {
                $provisionError = $result['message'] ?? 'Failed to provision WiFi account.';
            }
        }

        if ($provisionError) {
            Log::warning('Voucher auto-login provision failed', [
                'client_id' => $client->id,
                'router_id' => $router?->id,
                'voucher_code' => $code,
                'error' => $provisionError,
            ]);

            return view('client.auto-login-error', [
                'message' => 'Payment redeemed but WiFi setup failed: '.$provisionError,
                'pageName' => 'Hotspot',
            ]);
        }

        $loginUrl = $router->login_url ?? '';
        if (! $loginUrl && $router->gateway) {
            $loginUrl = 'http://'.$router->gateway.'/login';
        }

        return view('client.auto-login', [
            'username' => $username,
            'password' => $password,
            'loginUrl' => $loginUrl,
            'pageName' => 'Hotspot',
        ]);
    }

    private function uniqueUsername(string $phone): string
    {
        $username = $phone;
        $i = 1;

        while (Client::where('username', $username)->exists()) {
            $username = $phone.$i++;
        }

        return $username;
    }
}
