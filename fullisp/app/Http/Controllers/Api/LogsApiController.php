<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Logs\LogStorageService;
use App\Services\Radius\RadiusAccountingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Read-only monitoring API, protected by VerifyLogApiToken.
 *
 * Every response is tenant scoped to LOG_API_ADMIN_ID. Timestamps are ISO-8601
 * and octet counters are integers, so a frontend can feed them straight into
 * Chart.js / ApexCharts.
 */
class LogsApiController extends Controller
{
    public function __construct(
        private readonly LogStorageService $storage,
        private readonly RadiusAccountingService $radius,
    ) {}

    public function search(Request $request): JsonResponse
    {
        $filters = $this->filters($request);
        $perPage = max(1, min(200, (int) $request->input('per_page', 50)));
        $page = max(1, (int) $request->input('page', 1));

        $result = $this->storage->search(['admin_id' => $this->adminId($request)] + $filters, $perPage, $page);

        return response()->json([
            'data' => $result['data'],
            'meta' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'per_page' => $result['per_page'],
                'driver' => $result['driver'],
            ],
        ]);
    }

    public function topTalkers(Request $request): JsonResponse
    {
        $limit = max(1, min(100, (int) $request->input('limit', 20)));
        $filters = $this->filters($request) + ['admin_id' => $this->adminId($request)];

        return response()->json([
            'data' => $this->storage->topTalkers($filters, $limit),
            'meta' => ['limit' => $limit, 'driver' => $this->storage->driver()],
        ]);
    }

    public function stats(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->storage->stats($this->adminId($request)),
        ]);
    }

    public function radiusSessions(Request $request): JsonResponse
    {
        $adminId = $this->adminId($request);
        $result = $this->radius->sessions($adminId, [
            'username' => $request->input('username'),
            'ip' => $request->input('ip'),
            'status' => $request->input('status'),
            'from' => $request->input('from'),
            'to' => $request->input('to'),
        ], max(1, min(200, (int) $request->input('per_page', 50))), max(1, (int) $request->input('page', 1)));

        return response()->json([
            'data' => $result['data'],
            'summary' => $this->radius->summary($adminId),
            'meta' => ['total' => $result['total'], 'page' => $result['page'], 'per_page' => $result['per_page']],
        ]);
    }

    public function radiusHistory(Request $request, string $username): JsonResponse
    {
        return response()->json([
            'data' => $this->radius->history($username, $this->adminId($request), (int) $request->input('limit', 100)),
        ]);
    }

    public function radiusTopUsers(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->radius->topUsers(
                $this->adminId($request),
                $request->input('from'),
                $request->input('to'),
                (int) $request->input('limit', 20)
            ),
        ]);
    }

    private function adminId(Request $request): int
    {
        return (int) $request->attributes->get('log_admin_id', 0);
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'source_ip' => ['nullable', 'string', 'max:45'],
            'public_ip' => ['nullable', 'string', 'max:45'],
            'dest_ip' => ['nullable', 'string', 'max:45'],
            'username' => ['nullable', 'string', 'max:100'],
            'domain' => ['nullable', 'string', 'max:255'],
            'protocol' => ['nullable', 'string', 'max:20'],
            'action' => ['nullable', 'string', 'max:30'],
            'event_type' => ['nullable', 'string', 'max:40'],
            'router_id' => ['nullable', 'integer'],
        ]);
    }
}
