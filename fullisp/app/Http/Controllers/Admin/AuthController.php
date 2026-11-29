<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AdminResetPassword;
use App\Models\Admin;
use App\Services\SaasService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    private function adminHome(): string
    {
        $side = session('app_side');

        if (! $side) {
            $admin = Auth::guard('admin')->user();
            if ($admin && ! $admin->hasService('hotspot') && $admin->hasService('pppoe') && $admin->canModule('pppoe')) {
                $side = 'pppoe';
            }
        }

        return $side === 'pppoe' ? 'admin.pppoe.dashboard' : 'admin.dashboard';
    }

    public function showLogin()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route($this->adminHome());
        }

        return view('auth.admin-login');
    }

    public function showRegister()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route($this->adminHome());
        }

        return view('auth.admin-register');
    }

    public function register(Request $request)
    {
        $request->validate([
            'username' => 'required|string|min:3|unique:admins,username',
            'email' => 'required|email|unique:admins,email',
            'password' => 'required|string|min:6|confirmed',
            'full_name' => 'required|string',
            'phone' => 'required|string',
            'address' => 'required|string',
            'division' => 'required|string',
            'district' => 'required|string',
            'thana' => 'nullable|string',
            'services' => 'required|array|min:1',
            'services.*' => 'in:'.implode(',', Admin::SERVICES),
        ]);

        $saas = app(SaasService::class);

        $services = array_values(array_intersect(Admin::SERVICES, (array) $request->input('services', [])));

        $permissions = [
            'services' => $services,
        ];

        $admin = Admin::create([
            'isp_id' => $saas->nextIspId(),
            'username' => $request->username,
            'email' => $request->email,
            'password' => $request->password,
            'full_name' => $request->full_name,
            'phone' => $request->phone,
            'address' => $request->address,
            'division' => $request->input('division'),
            'district' => $request->input('district'),
            'thana' => $request->input('thana'),
            'role' => 'admin',
            'status' => true,
            'approved' => true,
            'permissions' => $permissions,
            'user_limit' => 0,
            'monthly_fee' => 0,
            'advance_balance' => 0,
        ]);

        return redirect()->route('admin.login')
            ->with('status', 'Registration successful! Your ISP account (ISP #'.$admin->isp_id.') is ready. Log in to choose your package.');
    }

    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $admin = Admin::where('username', $request->username)->orWhere('email', $request->username)->first();

        if (! $admin) {
            return back()->withErrors(['username' => 'No account found with these credentials'])->onlyInput('username');
        }

        if (! $admin->status) {
            return back()->withErrors(['username' => 'Your account has been disabled'])->onlyInput('username');
        }

        if (! $admin->approved) {
            return back()->withErrors(['username' => 'Your account is pending approval from the super admin.'])->onlyInput('username');
        }

        if ($admin->lock_until && $admin->lock_until->isFuture()) {
            return back()->withErrors(['username' => 'Account locked. Try again after '.$admin->lock_until->format('H:i:s')])->onlyInput('username');
        }

        if (! Hash::check($request->password, $admin->password)) {
            $attempts = $admin->login_attempts + 1;
            $lockUntil = $attempts >= 5 ? now()->addMinutes(15) : null;

            $admin->update([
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

        $admin->update([
            'login_attempts' => 0,
            'lock_until' => null,
            'last_login' => now(),
        ]);

        Auth::guard('admin')->login($admin);

        $request->session()->regenerate();

        return redirect()->route($this->adminHome());
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    public function showForgotPassword()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route($this->adminHome());
        }

        return view('auth.admin-forgot-password');
    }

    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $admin = Admin::where('email', $request->email)->where('status', true)->first();

        if ($admin) {
            $token = Str::random(64);

            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $admin->email],
                [
                    'token' => Hash::make($token),
                    'created_at' => now(),
                ]
            );

            Mail::to($admin->email)->send(new AdminResetPassword($admin, $token));
        }

        return back()->with('status', 'If an account with that email exists, a password reset link has been sent.');
    }

    public function showResetPassword($token)
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route($this->adminHome());
        }

        $record = DB::table('password_reset_tokens')
            ->where('created_at', '>', now()->subHour())
            ->get()
            ->first(function ($record) use ($token) {
                return Hash::check($token, $record->token);
            });

        if (! $record) {
            return redirect()->route('admin.forgot-password')
                ->withErrors(['email' => 'Invalid or expired reset link. Please request a new one.']);
        }

        return view('auth.admin-reset-password', ['token' => $token]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $record = DB::table('password_reset_tokens')
            ->where('email', $request->email)
            ->where('created_at', '>', now()->subHour())
            ->get()
            ->first(function ($record) use ($request) {
                return Hash::check($request->token, $record->token);
            });

        if (! $record) {
            return back()->withErrors(['email' => 'Invalid or expired reset token.']);
        }

        $admin = Admin::where('email', $request->email)->first();

        if (! $admin) {
            return back()->withErrors(['email' => 'No account found with this email.']);
        }

        $admin->update(['password' => $request->password]);

        DB::table('password_reset_tokens')->where('email', $request->email)->delete();

        return redirect()->route('admin.login')->with('status', 'Password reset successful! You can now log in.');
    }
}
