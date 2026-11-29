<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\SellingPackage;
use App\Services\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerPackageController extends Controller
{
    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $packages = SellingPackage::where('admin_id', $reseller->admin_id)
            ->where('status', true)
            ->when($reseller->allowedSellingPackageIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->with('basePackage')
            ->get()
            ->map(function ($pkg) use ($reseller) {
                $commission = app(ResellerService::class)->calculateCommission($reseller, $pkg);
                $pkg->reseller_cost = $commission['admin_amount'] ?? $commission['admin_share'] ?? 0;
                $pkg->reseller_mode = $commission['mode'];

                return $pkg;
            });

        return view('reseller.packages.index', compact('packages', 'reseller'));
    }

    public function edit($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $package = SellingPackage::where('admin_id', $reseller->admin_id)
            ->when($reseller->allowedSellingPackageIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->findOrFail($id);

        return view('reseller.packages.edit', compact('package', 'reseller'));
    }

    public function update(Request $request, $id)
    {
        $reseller = Auth::guard('reseller')->user();
        $package = SellingPackage::where('admin_id', $reseller->admin_id)
            ->when($reseller->allowedSellingPackageIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->findOrFail($id);

        $request->validate([
            'price' => 'required|numeric|min:0',
        ]);

        $resellerService = app(ResellerService::class);
        $cost = $resellerService->getResellerCost($reseller, $package);

        if ((float) $request->price < $cost) {
            return back()->with('error', 'Selling price cannot be less than admin cost (৳'.number_format($cost, 2).')')->withInput();
        }

        $package->update(['price' => $request->price]);

        return redirect()->route('reseller.packages.index')
            ->with('success', 'Package price updated');
    }
}
