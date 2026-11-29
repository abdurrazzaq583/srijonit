@extends('layouts.admin')

@section('content')
<h1 class="text-2xl font-bold text-white mb-6">Reseller Support Tickets</h1>

<form method="GET" class="mb-6 flex gap-2">
    <select name="status" class="px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm">
        <option value="">All Status</option>
        @foreach(\App\Models\ResellerTicket::STATUSES as $s)
            <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
        @endforeach
    </select>
    <select name="priority" class="px-3 py-2 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white text-sm">
        <option value="">All Priority</option>
        @foreach(\App\Models\ResellerTicket::PRIORITIES as $p)
            <option value="{{ $p }}" @selected(request('priority') === $p)>{{ ucfirst($p) }}</option>
        @endforeach
    </select>
    <button class="px-4 py-2 bg-gray-700 hover:bg-gray-600 text-white rounded-xl text-sm">Filter</button>
</form>

<div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="border-b border-gray-700/50 text-left text-xs uppercase tracking-wider text-gray-400">
                <th class="px-4 py-3">#</th>
                <th class="px-4 py-3">Reseller</th>
                <th class="px-4 py-3">Subject</th>
                <th class="px-4 py-3">Priority</th>
                <th class="px-4 py-3">Status</th>
                <th class="px-4 py-3">Updated</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-700/30">
            @forelse($tickets as $ticket)
            <tr>
                <td class="px-4 py-3 text-gray-400">{{ $ticket->id }}</td>
                <td class="px-4 py-3 text-white">{{ $ticket->reseller?->full_name }}</td>
                <td class="px-4 py-3"><a href="{{ route('admin.reseller-tickets.show', $ticket->id) }}" class="text-white hover:text-blue-400">{{ $ticket->subject }}</a></td>
                <td class="px-4 py-3 text-gray-300">{{ ucfirst($ticket->priority) }}</td>
                <td class="px-4 py-3">{{ ucfirst($ticket->status) }}</td>
                <td class="px-4 py-3 text-gray-400">{{ $ticket->updated_at->diffForHumans() }}</td>
            </tr>
            @empty
            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No tickets</td></tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-4">{{ $tickets->links() }}</div>
@endsection
