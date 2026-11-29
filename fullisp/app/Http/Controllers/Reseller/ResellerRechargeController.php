<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\Reseller;
use App\Models\ResellerRecharge;
use App\Services\ResellerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * bKash balance recharge requests with hierarchy approval.
 *
 * A sub-reseller's request is approved by its parent reseller; a top-level
 * reseller's request goes to the ISP admin panel. Direct transfers from a
 * parent to a child are recorded as already-approved recharges.
 */
class ResellerRechargeController extends Controller
{
    public function __construct(private ResellerService $resellerService) {}

    public function index(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $status = $request->input('status', 'all');

        $history = ResellerRecharge::query()
            ->where(function ($q) use ($reseller) {
                $q->where('reseller_id', $reseller->id)
                    ->orWhere('approver_id', $reseller->id);
            })
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->with(['reseller:id,full_name,username,parent_id', 'approver:id,full_name'])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $pendingForMe = $reseller->approvals()
            ->where('status', ResellerRecharge::STATUS_PENDING)
            ->count();

        $pendingList = $reseller->approvals()
            ->where('status', ResellerRecharge::STATUS_PENDING)
            ->with('reseller:id,full_name,username')
            ->latest()
            ->get();

        $pendingSent = $reseller->recharges()
            ->where('status', ResellerRecharge::STATUS_PENDING)
            ->count();

        $children = $reseller->children()
            ->orderBy('full_name')
            ->get(['id', 'full_name', 'username', 'balance']);

        $approver = $reseller->parent;

        return view('reseller.recharges.index', [
            'reseller' => $reseller,
            'history' => $history,
            'pendingForMe' => $pendingForMe,
            'pendingList' => $pendingList,
            'pendingSent' => $pendingSent,
            'children' => $children,
            'approver' => $approver,
        ]);
    }

    public function store(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:10'],
            'sender' => ['required', 'string', 'max:30'],
            'trx_id' => ['required', 'string', 'max:60'],
            'method' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $recharge = ResellerRecharge::create([
            'admin_id' => $reseller->admin_id,
            'reseller_id' => $reseller->id,
            'approver_id' => $reseller->parent_id,
            'amount' => (float) $data['amount'],
            'method' => $data['method'] ?? 'bKash',
            'sender' => $data['sender'],
            'trx_id' => Str::upper($data['trx_id']),
            'status' => ResellerRecharge::STATUS_PENDING,
            'notes' => $data['notes'] ?? null,
            'created_by' => $reseller->id,
        ]);

        $target = $recharge->approver?->full_name ?? 'ISP Admin';

        return back()->with(
            'success',
            'Recharge request #'.$recharge->id.' (৳'.number_format((float) $recharge->amount, 2).') sent to '.$target.' for approval.'
        );
    }

    public function approve($id)
    {
        $reseller = Auth::guard('reseller')->user();
        $recharge = $this->actionableRecharge($reseller, (int) $id);

        try {
            $this->resellerService->approveRecharge($recharge, $reseller, (int) $reseller->id);
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Recharge approved. ৳'.number_format((float) $recharge->amount, 2).' credited to '.$recharge->reseller?->full_name.'.');
    }

    public function reject(Request $request, $id)
    {
        $reseller = Auth::guard('reseller')->user();
        $recharge = $this->actionableRecharge($reseller, (int) $id);

        try {
            $this->resellerService->rejectRecharge($recharge, $request->input('note'));
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Recharge request #'.$recharge->id.' rejected.');
    }

    public function transfer(Request $request)
    {
        $reseller = Auth::guard('reseller')->user();

        $data = $request->validate([
            'reseller_id' => ['required', 'integer'],
            'amount' => ['required', 'numeric', 'min:1'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $child = $reseller->children()->findOrFail((int) $data['reseller_id']);

        try {
            $this->resellerService->transferBalance(
                $reseller->fresh(),
                $child,
                (float) $data['amount'],
                (int) $reseller->id,
                $data['note'] ?? null
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', '৳'.number_format((float) $data['amount'], 2).' transferred to '.$child->full_name.'.');
    }

    private function actionableRecharge(Reseller $reseller, int $id): ResellerRecharge
    {
        return $reseller->approvals()
            ->where('status', ResellerRecharge::STATUS_PENDING)
            ->findOrFail($id);
    }
}
