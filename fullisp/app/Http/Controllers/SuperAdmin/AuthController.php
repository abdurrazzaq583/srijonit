<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SuperAdmin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('superadmin')->check()) {
            return redirect()->route('sa.dashboard');
        }

        return view('sa.auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $admin = SuperAdmin::where('username', $request->username)->orWhere('email', $request->username)->first();

        if (! $admin || ! Hash::check($request->password, $admin->password)) {
            return back()->withErrors(['username' => 'Invalid super admin credentials'])->onlyInput('username');
        }

        Auth::guard('superadmin')->login($admin);
        $request->session()->regenerate();

        $admin->update(['last_login' => now()]);

        return redirect()->intended(route('sa.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('superadmin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('sa.login');
    }
}
