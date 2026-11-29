<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DoctorReport;
use Illuminate\Http\Request;

/**
 * Hotspot Doctor panel — lists Net Doctor diagnostic reports user-wise.
 *
 * Reports arrive through the token-guarded API (Api\DoctorReportController) and
 * carry the hotspot username, which is resolved to the owning admin on save.
 * The DoctorReport model's BelongsToAdmin scope keeps each admin limited to
 * reports from their own subscribers.
 */
class DoctorReportController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->input('q'));
        $layer = trim((string) $request->input('layer'));

        $query = DoctorReport::query()->with('client')->orderByDesc('checked_at');
        if ($q !== '') {
            $query->where(function ($w) use ($q) {
                $w->where('username', 'like', "%{$q}%")
                    ->orWhere('title', 'like', "%{$q}%")
                    ->orWhere('report_id', 'like', "%{$q}%");
            });
        }
        if ($layer !== '') {
            $query->where('layer', $layer);
        }
        $reports = $query->paginate(20)->withQueryString();

        // User-wise summary: one row per hotspot user, newest activity first.
        $users = DoctorReport::query()
            ->selectRaw('username, COUNT(*) as total, MAX(checked_at) as last_at')
            ->groupBy('username')
            ->orderByDesc('last_at')
            ->limit(50)
            ->get();

        $stats = [
            'total' => DoctorReport::count(),
            'users' => DoctorReport::select('username')->distinct()->count(),
            'healthy' => DoctorReport::where('layer', 'ok')->count(),
            'problems' => DoctorReport::where('layer', '!=', 'ok')->count(),
        ];

        return view('admin.doctor.index', compact('reports', 'users', 'stats', 'q', 'layer'));
    }

    public function show(DoctorReport $report)
    {
        return view('admin.doctor.show', compact('report'));
    }

    public function destroy(DoctorReport $report)
    {
        $report->delete();

        return redirect()->route('admin.doctor.index')->with('success', 'Report deleted.');
    }
}
