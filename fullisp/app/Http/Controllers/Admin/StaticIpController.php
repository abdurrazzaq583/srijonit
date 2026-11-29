<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StaticClient;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StaticIpController extends Controller
{
    public function index(Request $request)
    {
        $query = StaticClient::query();

        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('ip_address', 'like', "%{$q}%")
                    ->orWhere('mac_address', 'like', "%{$q}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $staticClients = $query->orderByDesc('id')->paginate(50)->withQueryString();

        $counts = [
            'total' => StaticClient::query()->count(),
            'active' => StaticClient::query()->where('status', 'active')->count(),
            'suspended' => StaticClient::query()->where('status', 'suspended')->count(),
        ];

        return view('admin.static.index', compact('staticClients', 'counts'));
    }

    public function create()
    {
        return view('admin.static.form', ['client' => null]);
    }

    public function store(Request $request)
    {
        StaticClient::create($this->validated($request));

        return redirect()->route('admin.static.index')->with('success', 'Static client added.');
    }

    public function edit(int $id)
    {
        $client = StaticClient::query()->findOrFail($id);

        return view('admin.static.form', ['client' => $client]);
    }

    public function update(Request $request, int $id)
    {
        $client = StaticClient::query()->findOrFail($id);
        $client->update($this->validated($request));

        return redirect()->route('admin.static.index')->with('success', 'Static client updated.');
    }

    public function destroy(int $id)
    {
        StaticClient::query()->findOrFail($id)->delete();

        return back()->with('success', 'Static client deleted.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:255',
            'ip_address' => 'required|string|max:255',
            'mac_address' => 'nullable|string|max:255',
            'gateway' => 'nullable|string|max:255',
            'subnet_mask' => 'nullable|string|max:32',
            'rate_limit' => 'nullable|string|max:255',
            'status' => ['required', Rule::in(array_keys(StaticClient::STATUSES))],
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);
    }
}
