<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ResellerSettingsController extends Controller
{
    public function index()
    {
        $reseller = Auth::guard('reseller')->user();

        return view('reseller.settings', compact('reseller'));
    }

    public function update(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $request->validate([
            'full_name' => 'required|string',
            'phone' => 'nullable|string',
            'email' => 'required|email|unique:resellers,email,'.$reseller->id,
            'current_password' => 'nullable|string',
            'password' => 'nullable|string|min:6|confirmed',
        ]);

        $data = $request->only(['full_name', 'phone', 'email']);

        if ($request->current_password && $request->password) {
            if (! Hash::check($request->current_password, $reseller->password)) {
                return back()->with('error', 'Current password is incorrect');
            }
            $data['password'] = $request->password;
        }

        $reseller->update($data);

        return back()->with('success', 'Settings updated');
    }
}
