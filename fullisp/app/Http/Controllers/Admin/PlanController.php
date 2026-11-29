<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\IspPackage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PlanController extends Controller
{
    public function select()
    {
        $packages = IspPackage::active()->ordered()->get();

        return view('admin.plan.select', [
            'packages' => $packages,
            'current' => Auth::guard('admin')->user(),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'package_id' => 'required|integer|exists:isp_packages,id',
        ]);

        $package = IspPackage::active()->find($request->package_id);

        if (! $package) {
            return back()->withErrors(['package_id' => 'That package is no longer available.']);
        }

        $admin = Auth::guard('admin')->user();

        $admin->update([
            'package_id' => $package->id,
            'user_limit' => $package->user_limit,
            'monthly_fee' => $package->price,
            'billing_start_date' => $admin->billing_start_date ?? now()->toDateString(),
        ]);

        return redirect()->route('admin.dashboard')
            ->with('status', 'Package '.$package->name.' ('.$package->user_limit.' users) activated for your panel.');
    }
}
