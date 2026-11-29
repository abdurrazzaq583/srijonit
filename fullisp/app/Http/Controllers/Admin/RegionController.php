<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\RegionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RegionController extends Controller
{
    public function __construct(private RegionService $regions)
    {
    }

    public function districts(Request $request): JsonResponse
    {
        $districts = collect($this->regions->districts($request->query('division_id')))
            ->map(fn ($d) => [
                'id' => (string) $d['id'],
                'name' => $d['name'],
                'bn_name' => $d['bn_name'] ?? $d['name'],
            ])
            ->values();

        return response()->json($districts);
    }

    public function upazilas(Request $request): JsonResponse
    {
        $upazilas = collect($this->regions->upazilas($request->query('district_id')))
            ->map(fn ($u) => [
                'id' => (string) $u['id'],
                'name' => $u['name'],
                'bn_name' => $u['bn_name'] ?? $u['name'],
            ])
            ->values();

        return response()->json($upazilas);
    }
}
