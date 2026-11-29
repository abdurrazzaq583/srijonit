<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\SellingPackage;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Services\HotspotService;
use App\Services\PaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class UserLoginController extends Controller
{
    protected $hotspotService;

    public function __construct(HotspotService $hotspotService)
    {
        $this->hotspotService = $hotspotService;
    }

    protected function supportNumber(): string
    {
        return Setting::get('support_number')
            ?: Setting::get('support_phone')
            ?: '01XXXXXXXXX';
    }

    protected function loginPageSettings(): array
    {
        $defaults = [
            'company_name' => Setting::get('company_name'),
            'company_address' => Setting::get('company_address'),
            'support_number' => $this->supportNumber(),
        ];

        return array_merge($defaults, Setting::getGroup('login_page'));
    }

    public function show()
    {
        $settings = $this->loginPageSettings();
        $packages = SellingPackage::with('basePackage')
            ->where('status', true)
            ->orderBy('price')
            ->get();
        $carousel = array_values(array_filter((array) json_decode((string) ($settings['carousel_images'] ?? '[]'), true)));

        return view('client.user-login', compact('settings', 'packages', 'carousel'));
    }

    public function process(Request $request)
    {
        $request->validate(['input' => 'required']);
        $input = trim($request->input);
        $supportNumber = $this->supportNumber();

        // ১. ভাউচার চেক
        $voucher = Voucher::where('voucher_code', $input)->orWhere('scratch_code', $input)->first();
        if ($voucher) {
            if ($voucher->status === 'available' && ! $voucher->isUsed() && ! $voucher->isExpired()) {
                // নতুন/অব্যবহৃত ভাউচার -> মোবাইল নম্বর চাই
                return view('client.voucher-phone', [
                    'voucher' => $voucher,
                    'supportNumber' => $supportNumber,
                ]);
            }

            // ব্যবহৃত / এক্সপায়ার্ড ভাউচার -> এর বিপরীতে ইউজার খুঁজি
            $client = $voucher->usedBy;

            return view('client.login-confirm', [
                'type' => 'voucher',
                'voucher' => $voucher,
                'client' => $client,
                'supportNumber' => $supportNumber,
            ]);
        }

        // ২. ইউজার বা ফোন চেক
        $client = Client::where('username', $input)->orWhere('phone', $input)->first();
        if ($client) {
            // এক্সপায়ার্ড হলে মেসেজ (ব্যবহৃত ভাউচার ফ্লোতে ব্যবহৃত)
            if ($client->isExpired() && $request->has('from_voucher')) {
                return back()->with('error', 'আপনার প্যাকেজের মেয়াদ শেষ হয়েছে ('.$client->expire_at?->format('d-m-Y').")। সাপোর্ট: $supportNumber")->withInput();
            }

            // সব ক্লায়েন্টের বেলায় ডিটেইলস দেখাই (লগইন বাটন শুধু eligible হলে)
            return view('client.login-confirm', [
                'type' => 'user',
                'client' => $client,
                'supportNumber' => $supportNumber,
            ]);
        }

        return back()->with('error', "ইউজার/ভাউচার খুঁজে পাওয়া যায়নি। সাপোর্ট নম্বরে যোগাযোগ করুন: $supportNumber")->withInput();
    }

    // ভাউচার + ফোন নম্বর পেলে এখানে আসবে (নতুন ভাউচার)
    public function voucherPhone(Request $request)
    {
        $request->validate([
            'voucher_code' => 'required',
            'phone' => 'required|digits_between:10,15',
        ]);

        $supportNumber = $this->supportNumber();
        $voucher = Voucher::where('voucher_code', $request->voucher_code)
            ->orWhere('scratch_code', $request->voucher_code)->first();

        if (! $voucher || $voucher->status !== 'available' || $voucher->isExpired()) {
            return back()->with('error', 'ভাউচারটি বৈধ নয় বা মেয়াদ শেষ।')->withInput();
        }

        $phone = ltrim($request->phone, '+');

        // আগে থেকেই ইউজার আছে কিনা
        $client = Client::where('username', $phone)->first();
        if (! $client) {
            $durationMinutes = $voucher->sellingPackage?->duration_value
                ?? $voucher->package?->duration_value
                ?? 1440;

            $client = Client::create([
                'username' => $phone,
                'password' => $phone,
                'full_name' => 'ইউজার - '.$phone,
                'phone' => $phone,
                'status' => 'active',
                'registered_by' => 'voucher',
                'voucher_id' => $voucher->id,
                'router_id' => $voucher->router_id,
                'hotspot_server' => $voucher->router?->hotspot_server ?? 'hotspot1',
                'speed_profile' => $voucher->sellingPackage?->user_profile ?? 'default',
                'selling_package_id' => $voucher->selling_package_id,
                'package_id' => $voucher->package_id,
                'expire_at' => now()->addMinutes($durationMinutes),
                'is_active' => true,
            ]);
        } else {
            // পুরনো ইউজার — মেয়াদ বাড়ানো যায় কিনা (ব্যবসার নিয়ম)
            if ($client->isExpired()) {
                $client->update(['expire_at' => now()->addMinutes(
                    $voucher->sellingPackage?->duration_value ?? $voucher->package?->duration_value ?? 1440
                ), 'status' => 'active', 'is_active' => true]);
            }
        }

        // ভাউচার ব্যবহার হয়ে গেছে
        $voucher->update([
            'status' => 'used',
            'used_by' => $client->id,
            'used_at' => now(),
        ]);
        $client->update(['voucher_id' => $voucher->id]);

        return $this->doLogin($client);
    }

    // ইউজার / ব্যবহৃত ভাউচার লগইন নিশ্চিত হলে
    public function confirm(Request $request)
    {
        $request->validate(['username' => 'required']);

        $client = Client::where('username', $request->username)->first();
        if (! $client) {
            return back()->with('error', 'ইউজার পাওয়া যায়নি।');
        }

        if ($client->isExpired()) {
            return back()->with('error', 'আপনার প্যাকেজের মেয়াদ শেষ হয়েছে। নতুন রিচার্জ করুন বা সাপোর্টে যোগাযোগ করুন।');
        }

        return $this->doLogin($client);
    }

    protected function doLogin(Client $client)
    {
        $supportNumber = $this->supportNumber();

        if ($client->isExpired()) {
            return back()->with('error', 'আপনার প্যাকেজের মেয়াদ শেষ হয়েছে ('.$client->expire_at?->format('d-m-Y').")। সাপোর্ট: $supportNumber");
        }

        $result = $this->hotspotService->processHotspotLogin(
            $client->id,
            $client->router_id ?? 21,
            $client->username
        );

        if ($result['success'] ?? false) {
            return view('client.auto-login', [
                'loginUrl' => $result['loginUrl'],
                'username' => $client->username,
                'password' => $client->username,
            ]);
        }

        return back()->with('error', 'লগইন ব্যর্থ: '.($result['message'] ?? 'অজানা ত্রুটি')).' সাপোর্ট: '.$supportNumber;
    }

    // ডিটেইলস পেজ (পেমেন্টের পর রিডাইরেক্ট)
    public function details(string $username)
    {
        $client = Client::where('username', $username)->first();
        if (! $client) {
            return redirect()->route('user-login.show')->with('error', 'ইউজার পাওয়া যায়নি।');
        }

        return view('client.login-confirm', [
            'type' => 'user',
            'client' => $client,
            'supportNumber' => $this->supportNumber(),
        ]);
    }

    // ল্যান্ডিং পেজ থেকে "কিনুন" → মোবাইল/ইউজারনেম দিয়ে খোঁজা হয়
    public function buyLookup(Request $request)
    {
        $request->validate(['phone' => 'required|string']);

        $client = Client::where('username', trim($request->phone))
            ->orWhere('phone', trim($request->phone))
            ->first();

        if (! $client) {
            return back()->with('error', 'এই নম্বরে কোনো অ্যাকাউন্ট পাওয়া যায়নি। আগে লগইন করুন অথবা '.$this->supportNumber().' নম্বরে যোগাযোগ করুন।');
        }

        return redirect()->route('user-login.buy', $client->username);
    }

    // প্যাকেজ কেনা / রিনিউ পেজ
    public function buy(string $username)
    {
        $client = Client::where('username', $username)->first();
        if (! $client) {
            return redirect()->route('user-login.show')->with('error', 'ইউজার পাওয়া যায়নি।');
        }

        $packages = SellingPackage::with('basePackage')
            ->where('status', true)
            ->orderBy('price')
            ->get();

        return view('client.buy', [
            'client' => $client,
            'packages' => $packages,
            'supportNumber' => $this->supportNumber(),
        ])->with('gateways', $this->availableGateways())
            ->with('demoMode', $this->demoMode());
    }

    // পেমেন্ট শুরু (বিল পরিশোধ বা প্যাকেজ কেনা)
    public function pay(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'method' => 'required|string',
            'selling_package_id' => 'nullable|integer',
            'amount' => 'nullable|numeric|min:1',
            'phone' => 'nullable|string|max:20',
        ]);

        $client = Client::where('username', $request->username)->first();
        if (! $client) {
            return back()->with('error', 'ইউজার পাওয়া যায়নি।');
        }

        $method = $request->method;
        $sellingPackage = null;
        $amount = (float) $request->amount;

        if ($request->selling_package_id) {
            $sellingPackage = SellingPackage::with('basePackage')
                ->where('id', $request->selling_package_id)
                ->where('status', true)
                ->first();
            if (! $sellingPackage) {
                return back()->with('error', 'প্যাকেজটি পাওয়া যায়নি।');
            }
            $amount = (float) $sellingPackage->price;
        }

        $invoice = 'PRT-'.strtoupper(Str::random(10));

        // ব্যালেন্স দিয়ে কিনলে সরাসরি কাটা যায়
        if ($method === 'balance') {
            if ($client->balance < $amount) {
                return back()->with('error', 'আপনার ব্যালেন্স অপর্যাপ্ত।');
            }

            return $this->completePayment($client, $sellingPackage, 'balance', $amount, $invoice, $request->phone, true);
        }

        $paymentService = app(PaymentService::class);

        // ডেমো/কনফিগার না থাকলে সরাসরি সফল দেখাই
        if ($this->demoMode() && ! $paymentService->isConfigured($method)) {
            return $this->completePayment($client, $sellingPackage, $method, $amount, $invoice, $request->phone, true);
        }

        $result = $paymentService->processPayment($method, $amount, $invoice, $request->phone ?? $client->phone ?? '');

        if (empty($result['success'])) {
            return back()->with('error', $result['message'] ?? 'পেমেন্ট শুরু করা যায়নি।');
        }

        Transaction::create([
            'admin_id' => $client->admin_id,
            'client_id' => $client->id,
            'type' => $sellingPackage ? 'package_purchase' : 'recharge',
            'method' => $method,
            'amount' => $amount,
            'fee' => 0,
            'net_amount' => $amount,
            'selling_package_id' => $sellingPackage?->id,
            'package_id' => $sellingPackage?->base_package_id,
            'sender_number' => $request->phone ?? $client->phone,
            'payment_ref' => $invoice,
            'status' => 'pending',
            'gateway_response' => $result,
        ]);

        if (! empty($result['redirect_url'])) {
            return redirect($result['redirect_url']);
        }

        return redirect()->route('user-login.details', $client->username)
            ->with('success', 'পেমেন্ট শুরু হয়েছে। আপনার '.strtoupper($method).' অ্যাপে পেমেন্ট সম্পন্ন করুন।');
    }

    // পেমেন্ট সফল হলে এখানে ব্যালেন্স / প্যাকেজ / মেয়াদ আপডেট
    protected function completePayment(Client $client, ?SellingPackage $sellingPackage, string $method, float $amount, string $invoice, ?string $phone, bool $paid = false)
    {
        $transaction = Transaction::create([
            'admin_id' => $client->admin_id,
            'client_id' => $client->id,
            'type' => $sellingPackage ? 'package_purchase' : 'recharge',
            'method' => $method,
            'amount' => $amount,
            'fee' => 0,
            'net_amount' => $amount,
            'selling_package_id' => $sellingPackage?->id,
            'package_id' => $sellingPackage?->base_package_id,
            'sender_number' => $phone ?? $client->phone,
            'payment_ref' => $invoice,
            'status' => $paid ? 'completed' : 'pending',
        ]);

        if (! $paid) {
            return redirect()->route('user-login.details', $client->username)
                ->with('error', 'পেমেন্ট এখনো সম্পন্ন হয়নি।');
        }

        if ($sellingPackage) {
            // প্যাকেজ কিনলে: মেয়াদ বাড়াই
            $base = $client->expire_at?->isFuture() ? $client->expire_at : now();
            $expireAt = $base->copy()->addMinutes($sellingPackage->duration_value ?? 1440);

            $client->update([
                'selling_package_id' => $sellingPackage->id,
                'package_id' => $sellingPackage->base_package_id,
                'router_id' => $sellingPackage->router_id,
                'hotspot_server' => $sellingPackage->router?->hotspot_server ?? $client->hotspot_server,
                'speed_profile' => $sellingPackage->basePackage?->user_profile ?? $client->speed_profile ?? 'default',
                'expire_at' => $expireAt,
                'status' => 'active',
                'is_active' => true,
            ]);

            $sellingPackage->increment('total_sold');
            $sellingPackage->increment('total_revenue', $amount);
            $sellingPackage->basePackage?->increment('total_sold');
            $sellingPackage->basePackage?->increment('total_revenue', $amount);

            return redirect()->route('user-login.details', $client->username)
                ->with('success', 'প্যাকেজ কিনা হয়েছে! মেয়াদ: '.$expireAt->format('d-m-Y h:i A'));
        }

        // বিল পরিশোধ: ব্যালেন্স যোগ
        $client->increment('balance', $amount);

        return redirect()->route('user-login.details', $client->username)
            ->with('success', '৳'.number_format($amount, 0).' পেমেন্ট সফল হয়েছে! ব্যালেন্স আপডেট হয়েছে।');
    }

    protected function availableGateways(): array
    {
        $paymentService = app(PaymentService::class);
        $gateways = collect(['bkash', 'rocket', 'nagad', 'dgepay', 'eps', 'paystation'])
            ->filter(fn (string $g) => $paymentService->isEnabled($g))
            ->filter(fn (string $g) => $paymentService->isConfigured($g) || $this->demoMode())
            ->values()
            ->all();

        if ($this->demoMode()) {
            array_unshift($gateways, 'manual');
        }

        return array_values(array_unique($gateways));
    }

    protected function demoMode(): bool
    {
        return app()->environment('local', 'testing');
    }
}
