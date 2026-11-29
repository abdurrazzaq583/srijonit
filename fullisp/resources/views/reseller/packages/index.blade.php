@extends('layouts.reseller')
@section('title', 'Packages - Reseller Panel')

@section('content')
<h1 class="text-2xl font-bold text-white mb-6">Packages</h1>

<div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead><tr class="border-b border-gray-700/50">
                <th class="px-4 py-3 text-left text-gray-400">Package</th>
                <th class="px-4 py-3 text-left text-gray-400">Duration</th>
                <th class="px-4 py-3 text-right text-gray-400">Admin Price</th>
                <th class="px-4 py-3 text-right text-gray-400">Your Price</th>
                <th class="px-4 py-3 text-center text-gray-400">Action</th>
            </tr></thead>
            <tbody class="divide-y divide-gray-700/30">
                @forelse($packages as $pkg)
                <tr class="hover:bg-gray-700/20">
                    <td class="px-4 py-3 text-white">{{ $pkg->name }}</td>
                    <td class="px-4 py-3 text-gray-300">{{ $pkg->getDurationText() }}</td>
                    <td class="px-4 py-3 text-right text-gray-400">৳{{ number_format($pkg->reseller_cost, 2) }}</td>
                    <td class="px-4 py-3 text-right text-emerald-400 font-medium">৳{{ number_format($pkg->price, 2) }}</td>
                    <td class="px-4 py-3 text-center">
                        <a href="{{ route('reseller.packages.edit', $pkg->id) }}" class="px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-white rounded-lg text-xs">Edit Price</a>
                    </td>
                </tr>
                @empty
                <tr><td colspan="5" class="px-4 py-8 text-center text-gray-500">No packages available</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
