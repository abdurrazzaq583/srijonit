<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SellingPackage;
use App\Models\Voucher;
use App\Services\VoucherService;
use App\Support\ConnectionMode;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class VoucherController extends Controller
{
    private VoucherService $voucherService;

    public function __construct(VoucherService $voucherService)
    {
        $this->voucherService = $voucherService;
    }

    public function index(Request $request)
    {
        $query = Voucher::with(['sellingPackage', 'package', 'usedBy']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($batchId = $request->input('batch_id')) {
            $query->where('batch_id', $batchId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('voucher_code', 'like', "%{$search}%")
                    ->orWhere('scratch_code', 'like', "%{$search}%");
            });
        }

        $vouchers = $query->latest()->paginate(20)->withQueryString();
        $batches = $this->voucherService->getBatches();

        return view('admin.vouchers.index', compact('vouchers', 'batches'));
    }

    public function generateForm()
    {
        $mode = ConnectionMode::hotspot();
        $sellingPackages = SellingPackage::where('status', true)
            ->with(['router', 'basePackage'])
            ->get();

        return view('admin.vouchers.generate', compact('sellingPackages'));
    }

    public function generate(Request $request)
    {
        $request->validate([
            'selling_package_id' => 'required|exists:selling_packages,id',
            'quantity' => 'required|integer|min:1|max:1000',
            'price_retail' => 'required|numeric|min:0',
            'price_bulk' => 'nullable|numeric|min:0',
            'batch_name' => 'required|string',
            'length' => 'required|integer|min:4|max:20',
            'charset' => 'required|in:lower,upper,mixed,digits,symbols',
            'expires_at' => 'nullable|date|after:now',
        ]);

        $sellingPackage = SellingPackage::findOrFail($request->selling_package_id);

        $result = $this->voucherService->generate(
            $sellingPackage->id,
            $request->quantity,
            (float) $request->price_retail,
            $request->input('price_bulk') !== null ? (float) $request->price_bulk : null,
            $request->batch_name,
            $sellingPackage->router_id,
            auth('admin')->id(),
            (int) $request->length,
            $request->charset,
            $request->expires_at
        );

        if ($request->input('action') === 'print') {
            return $this->downloadBatchPdf($result['batch_id'], "{$result['count']} vouchers generated. PDF ready to print.");
        }

        return redirect()->route('admin.vouchers.printList')
            ->with('success', "{$result['count']} vouchers generated in batch: {$result['batch_name']}");
    }

    public function printList(Request $request)
    {
        $query = Voucher::with(['sellingPackage', 'package']);

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($batchId = $request->input('batch_id')) {
            $query->where('batch_id', $batchId);
        }

        $batches = $this->voucherService->getBatches();
        $vouchers = $query->latest()->paginate(50)->withQueryString();

        return view('admin.vouchers.print-list', compact('vouchers', 'batches'));
    }

    public function printBatch($batchId)
    {
        $vouchers = Voucher::where('batch_id', $batchId)
            ->with(['sellingPackage', 'package'])
            ->get();

        if ($vouchers->isEmpty()) {
            return redirect()->route('admin.vouchers.index')
                ->with('error', 'Batch not found');
        }

        return view('admin.vouchers.print', compact('vouchers', 'batchId'));
    }

    public function printPdf($batchId)
    {
        return $this->downloadBatchPdf($batchId);
    }

    private function downloadBatchPdf($batchId, ?string $message = null)
    {
        $vouchers = Voucher::where('batch_id', $batchId)
            ->with(['sellingPackage', 'package'])
            ->orderBy('id')
            ->get();

        if ($vouchers->isEmpty()) {
            return redirect()->route('admin.vouchers.index')
                ->with('error', 'Batch not found');
        }

        $vouchers->each(function ($v) {
            if (! $v->printed) {
                $v->update(['printed' => true, 'print_count' => $v->print_count + 1]);
            } else {
                $v->increment('print_count');
            }
        });

        if ($message) {
            session()->flash('success', $message);
        }

        $pdf = Pdf::loadView('admin.vouchers.pdf', compact('vouchers', 'batchId'))
            ->setPaper('a4');

        return $pdf->download("vouchers-batch-{$batchId}.pdf");
    }

    public function destroy($id)
    {
        $voucher = Voucher::findOrFail($id);

        if ($voucher->printed) {
            return back()->with('error', 'Cannot delete a printed voucher.');
        }

        if ($voucher->status === 'used') {
            return back()->with('error', 'Cannot delete a used voucher.');
        }

        $voucher->delete();

        return back()->with('success', 'Voucher deleted successfully');
    }

    public function verify($code)
    {
        $result = $this->voucherService->verify($code);

        return response()->json($result);
    }
}
