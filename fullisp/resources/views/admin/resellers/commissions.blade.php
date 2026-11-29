@extends('layouts.admin')

@section('content')
<div class="flex items-center gap-3 mb-6">
    <a href="{{ route('admin.resellers.show', $reseller->id) }}" class="p-2 text-gray-400 hover:text-white rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></a>
    <h1 class="text-2xl font-bold text-white">Commission Rules — {{ $reseller->full_name }}</h1>
</div>

<div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl">
    <div>
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-700/50">
                    <th class="px-4 py-3 text-left text-gray-400">Package</th>
                    <th class="px-4 py-3 text-left text-gray-400">Price</th>
                    <th class="px-4 py-3 text-center text-gray-400">Mode</th>
                    <th class="px-4 py-3 text-center text-gray-400">Admin Share</th>
                    <th class="px-4 py-3 text-center text-gray-400">Reseller Share</th>
                    <th class="px-4 py-3 text-center text-gray-400">Action</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-700/30">
                @forelse($sellingPackages as $pkg)
                @php $rule = $rules->get($pkg->id); @endphp
                <tr class="hover:bg-gray-700/20">
                    <td class="px-4 py-3 text-white">{{ $pkg->name }}</td>
                    <td class="px-4 py-3 text-gray-300">৳{{ number_format($pkg->price, 2) }}</td>
                    <td colspan="4" class="px-4 py-3">
                        <form method="POST" action="{{ route('admin.resellers.updateCommission', [$reseller->id, $pkg->id]) }}" class="flex items-center gap-2" x-data="{ mode: '{{ $rule->commission_mode ?? $reseller->admin->reseller_commission_mode ?? 'percentage' }}', adminShare: '{{ $rule->admin_share ?? $reseller->admin->default_admin_share ?? 50 }}', price: {{ $pkg->price }} }">
                            @csrf
                            <select name="commission_mode" x-model="mode" class="px-2 py-1.5 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-xs">
                                <option value="percentage">%</option>
                                <option value="fixed">Fixed</option>
                            </select>
                            <input type="number" name="admin_share" x-model="adminShare" step="0.01" min="0" class="w-20 px-2 py-1.5 bg-gray-900/50 border border-gray-600/50 rounded-lg text-white text-xs text-center">
                            <span class="text-gray-500 text-xs" x-text="mode === 'percentage' ? '%' : '৳'"></span>
                            <span class="text-gray-500 text-xs">→</span>
                            <span class="text-emerald-400 text-xs font-medium" x-text="mode === 'percentage' ? (100 - parseFloat(adminShare || 0)).toFixed(1) + '%' : '৳' + (price - parseFloat(adminShare || 0)).toFixed(2)"></span>
                            <button type="submit" class="px-3 py-1.5 bg-blue-600/80 hover:bg-blue-500 text-white text-xs rounded-lg">Save</button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No selling packages found</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
