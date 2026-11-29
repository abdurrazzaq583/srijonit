@extends('layouts.superadmin')

@section('title', 'ISP Packages')

@section('breadcrumb')
    <span class="text-gray-500">Super Admin</span>
    <span class="text-gray-600">/</span>
    <span>ISP Packages</span>
@endsection

@section('content')
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white">ISP Packages</h1>
            <p class="text-sm text-gray-400 mt-1">Capacity packages new ISPs choose on first login (price and user limit per panel)</p>
        </div>
        <a href="{{ route('sa.isp-packages.create') }}"
            class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white text-sm font-semibold rounded-xl transition-all">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path d="M12 5v14"/><path d="M5 12h14"/>
            </svg>
            Add Package
        </a>
    </div>

    <div class="bg-gray-900 border border-gray-800 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-xs uppercase tracking-wider text-gray-500 border-b border-gray-800">
                        <th class="px-5 py-3 font-semibold">Package</th>
                        <th class="px-5 py-3 font-semibold">User Limit</th>
                        <th class="px-5 py-3 font-semibold">Price / mo</th>
                        <th class="px-5 py-3 font-semibold">Admins</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-800/60">
                    @forelse ($packages as $package)
                        <tr class="hover:bg-gray-800/40 transition-colors">
                            <td class="px-5 py-4">
                                <p class="font-semibold text-white">{{ $package->name }}</p>
                                <p class="text-xs text-gray-500">{{ $package->description }}</p>
                            </td>
                            <td class="px-5 py-4 text-gray-300">{{ number_format($package->user_limit) }} users</td>
                            <td class="px-5 py-4 text-gray-300">{{ number_format((float) $package->price) }} TK</td>
                            <td class="px-5 py-4 text-gray-300">{{ $package->admins_count ?? $package->admins()->count() }}</td>
                            <td class="px-5 py-4">
                                @if ($package->is_active)
                                    <span class="inline-flex items-center rounded-full bg-emerald-500/15 px-2 py-0.5 text-xs font-semibold text-emerald-400">Active</span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-gray-600/20 px-2 py-0.5 text-xs font-semibold text-gray-400">Hidden</span>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center gap-2">
                                    <a href="{{ route('sa.isp-packages.edit', $package->id) }}"
                                        class="px-3 py-1.5 bg-gray-800 hover:bg-gray-700 text-white text-xs font-medium rounded-lg transition-colors">Edit</a>
                                    <form method="POST" action="{{ route('sa.isp-packages.destroy', $package->id) }}"
                                        onsubmit="return confirm('Delete {{ $package->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-rose-600/20 hover:bg-rose-600/30 text-rose-400 text-xs font-medium rounded-lg transition-colors">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-gray-500">No packages yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
