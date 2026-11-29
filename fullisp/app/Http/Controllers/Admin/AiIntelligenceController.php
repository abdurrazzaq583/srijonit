<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AiAlert;
use App\Models\Client;
use App\Models\HotspotActive;
use App\Models\Router;
use App\Services\AiIntelligenceService;
use App\Services\HotspotService;
use App\Services\PppoeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AiIntelligenceController extends Controller
{
    private AiIntelligenceService $ai;

    private PppoeService $pppoeService;

    private HotspotService $hotspotService;

    public function __construct(AiIntelligenceService $ai, PppoeService $pppoeService, HotspotService $hotspotService)
    {
        $this->ai = $ai;
        $this->pppoeService = $pppoeService;
        $this->hotspotService = $hotspotService;
    }

    public function index(Request $request)
    {
        $adminId = Auth::id();
        $type = $request->query('type');

        $alerts = AiAlert::with('client', 'router')
            ->where('admin_id', $adminId)
            ->where(function ($q) {
                $q->whereIn('scope', ['hotspot', 'shared'])->orWhereNull('scope');
            })
            ->when($type, fn ($q) => $q->where('type', $type))
            ->latest()
            ->limit(50)
            ->get();

        $resolve = $request->query('resolve');
        if (is_numeric($resolve)) {
            $alert = AiAlert::where('id', $resolve)->where('admin_id', $adminId)->first();
            if ($alert) {
                $alert->resolve();

                return redirect()->route('admin.ai.index')->with('success', 'Alert resolved.');
            }
        }

        $routers = Router::where('admin_id', $adminId)->get();
        $hsactive = HotspotActive::with('client')
            ->whereIn('router_id', $routers->pluck('id'))
            ->latest('started_at')
            ->limit(50)
            ->get();

        $rates = array_filter(
            $this->ai->usageRates(),
            fn ($r) => in_array($r['client_id'], Client::where('admin_id', $adminId)->pluck('id')->all(), true)
        );

        return view('admin.ai.index', compact('alerts', 'routers', 'hsactive', 'rates'));
    }

    public function runNow(Request $request)
    {
        $adminId = Auth::id();

        // scope: sync only this admin's routers
        $routers = Router::where('admin_id', $adminId)->get();
        foreach ($routers as $router) {
            $this->pppoeService->syncActive($router);
            $this->hotspotService->syncRouter($router);
        }

        $this->ai->detectAnomalies();
        $this->ai->computeChurn();
        $this->ai->healthCheck();

        return redirect()->route('admin.ai.index')->with('success', 'AI intelligence pass completed.');
    }

    public function diagnosticsApi(Request $request)
    {
        $phone = $request->input('phone') ?? $request->input('username');

        if (! $phone) {
            return response()->json(['error' => 'Missing phone or username.'], 422);
        }

        $diagnostic = $this->ai->diagnostics($phone);

        $reply = $diagnostic['reply'];
        $message = $request->input('message');
        if ($message && mb_stripos($message, 'speed') !== false) {
            $reply .= "\nSpeed tip: reboot the router and re-test. Check nearby interference if the issue persists.";
        }

        return response()->json($diagnostic + ['reply' => $reply]);
    }
}
