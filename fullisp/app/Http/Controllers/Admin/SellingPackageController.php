<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Router;
use App\Models\SellingPackage;
use App\Support\ConnectionMode;
use Illuminate\Http\Request;

class SellingPackageController extends Controller
{
    public function index()
    {
        $packages = SellingPackage::with(['router', 'basePackage'])->latest()->paginate(20);

        return view('admin.selling-packages.index', compact('packages'));
    }

    public function create()
    {
        $mode = ConnectionMode::hotspot();
        $routers = Router::where('auth_mode', $mode)->where('status', 'online')->get();
        $basePackages = $this->basePackagesFor($mode);

        return view('admin.selling-packages.create', compact('routers', 'basePackages', 'mode'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'router_id' => 'required|exists:routers,id',
            'base_package_id' => 'required|exists:packages,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'bulk_price' => 'nullable|numeric|min:0',
            'duration' => 'nullable|required_with:duration_type|integer|min:1',
            'duration_type' => 'nullable|in:hours,days,months',
            'device_limit' => 'nullable|integer|min:0',
        ]);

        $basePackage = Package::findOrFail($request->base_package_id);
        if (ConnectionMode::hotspot() !== 'radius' && ! $basePackage->user_profile) {
            return back()->withInput()->with('error', 'The selected base package has no MikroTik profile. Select a profile-synced package.');
        }

        SellingPackage::create([
            'router_id' => $request->router_id,
            'base_package_id' => $request->base_package_id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'bulk_price' => $request->bulk_price,
            'duration_value' => $this->durationToMinutes($request->duration, $request->duration_type),
            'device_limit' => $request->device_limit,
            'status' => true,
        ]);

        return redirect()->route('admin.selling-packages.index')
            ->with('success', 'Selling package created successfully');
    }

    public function edit($id)
    {
        $package = SellingPackage::findOrFail($id);
        $mode = ConnectionMode::hotspot();
        $routers = Router::where('auth_mode', $mode)->get();
        $basePackages = $this->basePackagesFor($mode);

        return view('admin.selling-packages.edit', compact('package', 'routers', 'basePackages', 'mode'));
    }

    public function update(Request $request, $id)
    {
        $package = SellingPackage::findOrFail($id);

        $request->validate([
            'router_id' => 'required|exists:routers,id',
            'base_package_id' => 'required|exists:packages,id',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0',
            'bulk_price' => 'nullable|numeric|min:0',
            'duration' => 'nullable|required_with:duration_type|integer|min:1',
            'duration_type' => 'nullable|in:hours,days,months',
            'device_limit' => 'nullable|integer|min:0',
            'status' => 'boolean',
        ]);

        $basePackage = Package::findOrFail($request->base_package_id);
        if (ConnectionMode::hotspot() !== 'radius' && ! $basePackage->user_profile) {
            return back()->withInput()->with('error', 'The selected base package has no MikroTik profile. Select a profile-synced package.');
        }

        $package->update([
            'router_id' => $request->router_id,
            'base_package_id' => $request->base_package_id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'bulk_price' => $request->bulk_price,
            'duration_value' => $this->durationToMinutes($request->duration, $request->duration_type),
            'device_limit' => $request->device_limit,
            'status' => $request->boolean('status'),
        ]);

        return redirect()->route('admin.selling-packages.index')
            ->with('success', 'Selling package updated successfully');
    }

    public function destroy($id)
    {
        $package = SellingPackage::findOrFail($id);

        if ($package->clients()->count() > 0) {
            return back()->with('error', 'এই Selling Package এর অধীনে client আছে। আগে client ডিলিট করুন, তারপর package ডিলিট করুন।');
        }

        if ($package->vouchers()->count() > 0) {
            return back()->with('error', 'এই Selling Package এর সাথে voucher আছে। আগে voucher ডিলিট করুন, তারপর package ডিলিট করুন।');
        }

        $package->delete();

        return redirect()->route('admin.selling-packages.index')
            ->with('success', 'Selling package deleted successfully');
    }

    /**
     * The base packages a selling package may be linked to. In RADIUS mode the
     * rate limit travels in the package's RADIUS group, so a MikroTik profile
     * is optional; in API mode a profile-synced package is required.
     */
    private function basePackagesFor(string $mode)
    {
        return $mode === 'radius'
            ? Package::orderBy('name')->get()
            : Package::whereNotNull('user_profile')->get();
    }

    private function durationToMinutes($duration, $type): ?int
    {
        if (! $duration || ! $type) {
            return null;
        }

        return match ($type) {
            'hours' => (int) $duration * 60,
            'days' => (int) $duration * 1440,
            'months' => (int) $duration * 43200,
            default => (int) $duration,
        };
    }
}
