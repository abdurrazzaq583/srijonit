<?php

namespace App\Http\Controllers\SelfCare;

use App\Http\Controllers\Controller;
use App\Support\SelfCareSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SelfCareAuthController extends Controller
{
    public function showLogin()
    {
        if (Auth::guard('pppoe')->check()) {
            return redirect()->route('selfcare.dashboard');
        }

        if (! SelfCareSettings::enabled()) {
            return response()->view('selfcare.disabled');
        }

        return view('selfcare.login');
    }

    public function login(Request $request)
    {
        if (! SelfCareSettings::enabled()) {
            return response()->view('selfcare.disabled');
        }

        $credentials = $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        if (Auth::guard('pppoe')->attempt($credentials)) {
            $request->session()->regenerate();

            return redirect()->intended(route('selfcare.dashboard'));
        }

        return back()
            ->withErrors(['username' => 'Username or password is incorrect.'])
            ->onlyInput('username');
    }

    public function logout(Request $request)
    {
        Auth::guard('pppoe')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('selfcare.login');
    }
}
