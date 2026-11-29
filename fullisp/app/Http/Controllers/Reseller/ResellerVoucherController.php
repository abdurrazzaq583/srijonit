<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\SellingPackage;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ResellerVoucherController extends Controller
{
    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $query = Voucher::where('reseller_id', $reseller->id)
            ->with(['package', 'sellingPackage']);

        if ($request->status) {
            $query->where('status', $request->status);
        }

        $vouchers = $query->latest()->paginate(20);

        return view('reseller.vouchers.index', compact('vouchers', 'reseller'));
    }

    public function generateForm()
    {
        $reseller = Auth::guard('reseller')->user();

        $packages = SellingPackage::where('admin_id', $reseller->admin_id)
            ->where('status', true)
            ->when($reseller->allowedSellingPackageIds(), fn ($q, $ids) => $q->whereIn('id', $ids))
            ->with('basePackage')
            ->get();

        return view('reseller.vouchers.generate', compact('packages', 'reseller'));
    }

    public function generate(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $request->validate([
            'selling_package_id' => 'required|exists:selling_packages,id',
            'quantity' => 'required|integer|min:1|max:100',
            'price' => 'required|numeric|min:0',
        ]);

        $sellingPackage = SellingPackage::with('basePackage')->find($request->selling_package_id);
        if (! $sellingPackage || $sellingPackage->admin_id !== $reseller->admin_id) {
            return back()->with('error', 'Invalid package');
        }

        $allowed = $reseller->allowedSellingPackageIds();
        if ($allowed !== null && ! in_array((int) $sellingPackage->id, $allowed, true)) {
            return back()->with('error', 'This package is not assigned to you.');
        }

        $unitCost = app(\App\Services\ResellerService::class)->getResellerCost($reseller, $sellingPackage);
        $resellerCost = $unitCost * (int) $request->quantity;

        if ($resellerCost > 0 && ! $reseller->hasCredit($resellerCost, true)) {
            return back()->with('error', 'Insufficient balance to generate vouchers. Required admin cost: ৳'.number_format($resellerCost, 2));
        }

        $batchId = 'RS-V-'.strtoupper(Str::random(8));
        $vouchers = [];

        for ($i = 0; $i < $request->quantity; $i++) {
            $vouchers[] = Voucher::create([
                'admin_id' => $reseller->admin_id,
                'reseller_id' => $reseller->id,
                'package_id' => $sellingPackage->base_package_id,
                'selling_package_id' => $sellingPackage->id,
                'price' => $request->price,
                'batch_id' => $batchId,
                'status' => 'available',
            ]);
        }

        if ($resellerCost > 0) {
            app(\App\Services\ResellerService::class)->debitBalance($reseller, $resellerCost, 'VOUCHER-'.$batchId, 'auto', 'Vouchers generated: '.$request->quantity);
        }

        return redirect()->route('reseller.vouchers.print', $batchId)
            ->with('success', count($vouchers).' vouchers generated (charged if applicable)');
    }

    public function printList()
    {
        $reseller = Auth::guard('reseller')->user();

        $batches = Voucher::where('reseller_id', $reseller->id)
            ->whereNotNull('batch_id')
            ->select('batch_id', DB::raw('COUNT(*) as count'))
            ->groupBy('batch_id')
            ->orderByDesc('batch_id')
            ->paginate(20);

        return view('reseller.vouchers.print-list', compact('batches', 'reseller'));
    }

    public function printBatch($batchId)
    {
        $reseller = Auth::guard('reseller')->user();

        $vouchers = Voucher::where('reseller_id', $reseller->id)
            ->where('batch_id', $batchId)
            ->with(['package', 'sellingPackage'])
            ->get();

        return view('reseller.vouchers.print', compact('vouchers', 'batchId', 'reseller'));
    }
}
