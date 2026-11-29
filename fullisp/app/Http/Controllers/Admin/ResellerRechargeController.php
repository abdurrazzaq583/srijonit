<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ResellerRecharge;
use App\Services\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ResellerRechargeController extends Controller
{
    public function __construct(private ResellerService $resellerService) {}

    public function index(Request $request)
    {
        $admin = Auth::guard('admin')->user();

        $status = $request->input('status', 'pending');

        $recharges = ResellerRecharge::query()
            ->where('admin_id', $admin->id)
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->with(['reseller:id,full_name,username,balance,parent_id', 'approver:id,full_name'])
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $counts = [
            'pending' => ResellerRecharge::where('admin_id', $admin->id)->where('status', 'pending')->count(),
            'approved' => ResellerRecharge::where('admin_id', $admin->id)->where('status', 'approved')->count(),
            'rejected' => ResellerRecharge::where('admin_id', $admin->id)->where('status', 'rejected')->count(),
        ];

        return view('admin.reseller-recharges.index', compact('admin', 'recharges', 'counts', 'status'));
    }

    public function approve($id)
    {
        $admin = Auth::guard('admin')->user();
        $recharge = ResellerRecharge::where('admin_id', $admin->id)
            ->where('status', ResellerRecharge::STATUS_PENDING)
            ->findOrFail($id);

        try {
            $this->resellerService->approveRecharge($recharge, null, (int) $admin->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Recharge #'.$recharge->id.' approved. ৳'.number_format((float) $recharge->amount, 2).' credited to '.$recharge->reseller?->full_name.'.');
    }

    public function reject(Request $request, $id)
    {
        $admin = Auth::guard('admin')->user();
        $recharge = ResellerRecharge::where('admin_id', $admin->id)
            ->where('status', ResellerRecharge::STATUS_PENDING)
            ->findOrFail($id);

        try {
            $this->resellerService->rejectRecharge($recharge, $request->input('note'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Recharge #'.$recharge->id.' rejected.');
    }
}
