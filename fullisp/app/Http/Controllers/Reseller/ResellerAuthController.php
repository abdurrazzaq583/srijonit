<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use App\Models\ResellerStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ResellerAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('reseller')->check()) {
            return redirect()->route('reseller.dashboard');
        }

        return view('reseller.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $reseller = Reseller::where('username', $request->username)
            ->orWhere('email', $request->username)
            ->first();

        if (! $reseller) {
            return $this->loginStaff($request);
        }

        if (! $reseller->status) {
            return back()->withErrors(['username' => 'Account disabled'])->onlyInput('username');
        }

        if ($reseller->lock_until && $reseller->lock_until->isFuture()) {
            return back()->withErrors(['username' => 'Account locked. Try again later'])->onlyInput('username');
        }

        if (! Hash::check($request->password, $reseller->password)) {
            $attempts = $reseller->login_attempts + 1;
            $lockUntil = $attempts >= 5 ? now()->addMinutes(15) : null;

            $reseller->update([
                'login_attempts' => $attempts,
                'lock_until' => $lockUntil,
            ]);

            $remaining = 5 - $attempts;
            $message = 'Invalid credentials';
            if ($remaining > 0) {
                $message .= ". {$remaining} attempts remaining";
            }

            return back()->withErrors(['username' => $message])->onlyInput('username');
        }

        $reseller->update([
            'login_attempts' => 0,
            'lock_until' => null,
            'last_login' => now(),
        ]);

        Auth::guard('reseller')->login($reseller);
        $request->session()->forget(['reseller_staff_id', 'reseller_staff_name', 'reseller_staff_permissions']);
        $request->session()->regenerate();

        return redirect()->intended(route('reseller.dashboard'));
    }

    private function loginStaff(Request $request)
    {
        $staff = ResellerStaff::where('username', $request->username)->first();

        if (! $staff) {
            return back()->withErrors(['username' => 'No account found'])->onlyInput('username');
        }

        if (! $staff->status) {
            return back()->withErrors(['username' => 'Account disabled'])->onlyInput('username');
        }

        if ($staff->lock_until && $staff->lock_until->isFuture()) {
            return back()->withErrors(['username' => 'Account locked. Try again later'])->onlyInput('username');
        }

        if (! Hash::check($request->password, $staff->password)) {
            $attempts = $staff->login_attempts + 1;
            $staff->update([
                'login_attempts' => $attempts,
                'lock_until' => $attempts >= 5 ? now()->addMinutes(15) : null,
            ]);

            return back()->withErrors(['username' => 'Invalid credentials'])->onlyInput('username');
        }

        $reseller = $staff->reseller;

        if (! $reseller || ! $reseller->status) {
            return back()->withErrors(['username' => 'Reseller account unavailable'])->onlyInput('username');
        }

        $staff->update(['login_attempts' => 0, 'lock_until' => null, 'last_login' => now()]);

        Auth::guard('reseller')->login($reseller);
        $request->session()->put('reseller_staff_id', $staff->id);
        $request->session()->put('reseller_staff_name', $staff->name);
        $request->session()->put('reseller_staff_permissions', $staff->permissions ?? []);
        $request->session()->regenerate();

        return redirect()->intended(route('reseller.dashboard'));
    }

    public function logout(Request $request)
    {
        $adminId = $request->session()->pull('impersonator_admin_id');

        Auth::guard('reseller')->logout();

        if ($adminId) {
            $request->session()->regenerate();
            Auth::guard('admin')->loginUsingId($adminId);

            return redirect()->route('admin.resellers.index')->with('success', 'Returned to admin account');
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('reseller.login');
    }

    public function stopImpersonation(Request $request)
    {
        $adminId = $request->session()->pull('impersonator_admin_id');

        Auth::guard('reseller')->logout();

        if (! $adminId) {
            return redirect()->route('reseller.login');
        }

        $request->session()->regenerate();
        Auth::guard('admin')->loginUsingId($adminId);

        return redirect()->route('admin.resellers.index')->with('success', 'Returned to admin account');
    }
}
