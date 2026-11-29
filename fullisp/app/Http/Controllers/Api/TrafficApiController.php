<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\NetworkDevice;
use App\Services\Traffic\TrafficStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Traffic / health time-series API. Same transport guard as the log API.
 */
class TrafficApiController extends Controller
{
    public function __construct(private readonly TrafficStorageService $storage) {}

    public function series(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $this->assertDevice($this->adminId($request), $data['device_id']);

        $series = $this->storage->trafficSeries($data + ['admin_id' => $this->adminId($request)]);

        return response()->json([
            'series' => $series,
            'chart' => [
                'labels' => $series['labels'],
                'datasets' => [
                    ['label' => 'Download (in)', 'data' => $series['in_bps']],
                    ['label' => 'Upload (out)', 'data' => $series['out_bps']],
                ],
            ],
            'meta' => [
                'device_id' => $data['device_id'],
                'if_index' => $data['if_index'] ?? null,
                'bucket' => $data['bucket'],
                'driver' => $series['driver'],
            ],
        ]);
    }

    public function health(Request $request): JsonResponse
    {
        $data = $this->validated($request, false);
        $this->assertDevice($this->adminId($request), $data['device_id']);

        $series = $this->storage->healthSeries($data + ['admin_id' => $this->adminId($request)]);

        return response()->json([
            'series' => $series,
            'chart' => [
                'labels' => $series['labels'],
                'datasets' => [
                    ['label' => 'CPU %', 'data' => $series['cpu']],
                    ['label' => 'Memory %', 'data' => $series['memory']],
                ],
            ],
            'meta' => ['device_id' => $data['device_id'], 'bucket' => $data['bucket'], 'driver' => $series['driver']],
        ]);
    }

    public function latest(Request $request): JsonResponse
    {
        $adminId = $this->adminId($request);

        return response()->json([
            'interfaces' => $this->storage->latestInterfaces($adminId, 100),
            'health' => $this->storage->latestHealth($adminId, 100),
            'driver' => $this->storage->driver(),
        ]);
    }

    private function adminId(Request $request): int
    {
        return (int) $request->attributes->get('log_admin_id', 0);
    }

    /**
     * @return array{device_type:string, device_id:int, if_index:?int, from:?string, to:?string, bucket:int}
     */
    private function validated(Request $request, bool $withInterface = true): array
    {
        $data = $request->validate([
            'device_id' => ['required', 'integer', 'min:1'],
            'if_index' => ['nullable', 'integer', 'min:0', 'max:4294967295'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
            'bucket' => ['nullable', 'integer', 'min:10', 'max:86400'],
        ]);

        return [
            'device_type' => 'network_device',
            'device_id' => (int) $data['device_id'],
            'if_index' => isset($data['if_index']) ? (int) $data['if_index'] : null,
            'from' => $data['from'] ?? null,
            'to' => $data['to'] ?? null,
            'bucket' => (int) ($data['bucket'] ?? 300),
        ];
    }

    private function assertDevice(int $adminId, int $deviceId): void
    {
        $exists = NetworkDevice::query()
            ->where('admin_id', $adminId)
            ->whereKey($deviceId)
            ->exists();

        abort_unless($exists, 404, 'Device not found for this account.');
    }
}
