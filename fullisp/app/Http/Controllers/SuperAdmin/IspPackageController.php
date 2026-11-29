<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Models\IspPackage;
use Illuminate\Http\Request;

class IspPackageController extends Controller
{
    public function index()
    {
        $packages = IspPackage::ordered()->get();

        return view('sa.isp-packages.index', compact('packages'));
    }

    public function create()
    {
        return view('sa.isp-packages.form', ['package' => new IspPackage()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        IspPackage::create($data);

        return redirect()->route('sa.isp-packages.index')
            ->with('success', 'Package created.');
    }

    public function edit($id)
    {
        $package = IspPackage::findOrFail($id);

        return view('sa.isp-packages.form', compact('package'));
    }

    public function update(Request $request, $id)
    {
        $package = IspPackage::findOrFail($id);

        $package->update($this->validated($request));

        // Keep active admins in sync with their package's limits.
        Admin::where('package_id', $package->id)->update([
            'user_limit' => $package->user_limit,
            'monthly_fee' => $package->price,
        ]);

        return redirect()->route('sa.isp-packages.index')
            ->with('success', 'Package updated and applied to its admins.');
    }

    public function destroy($id)
    {
        $package = IspPackage::findOrFail($id);

        if (Admin::where('package_id', $package->id)->exists()) {
            return back()->with('error', 'This package is in use by admins and cannot be deleted.');
        }

        $package->delete();

        return redirect()->route('sa.isp-packages.index')
            ->with('success', 'Package deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'user_limit' => 'required|integer|min:1',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string|max:255',
            'sort_order' => 'nullable|integer|min:0',
        ], [
            'user_limit' => 'user limit',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        $data['sort_order'] = (int) $request->input('sort_order', 0);

        return $data;
    }
}
