@extends('layouts.admin')

@section('content')
<div class="flex items-center gap-3 mb-6">
    <a href="{{ route('admin.reseller-tickets.index') }}" class="p-2 text-gray-400 hover:text-white rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m15 18-6-6 6-6"/></svg></a>
    <h1 class="text-2xl font-bold text-white">{{ $ticket->subject }}</h1>
</div>

<div class="mb-4 flex flex-wrap gap-2 text-xs">
    <span class="px-2 py-1 rounded bg-gray-700 text-gray-300">#{{ $ticket->id }}</span>
    <span class="px-2 py-1 rounded bg-gray-700 text-gray-300">{{ $ticket->reseller?->full_name }}</span>
    <span class="px-2 py-1 rounded bg-gray-700 text-gray-300">{{ ucfirst($ticket->priority) }}</span>
    <span class="px-2 py-1 rounded bg-gray-700 text-gray-300">{{ ucfirst($ticket->status) }}</span>
</div>

<div class="space-y-3 mb-6">
    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-4">
        <p class="text-xs text-gray-400 mb-1">{{ $ticket->created_at->format('d M Y H:i') }} · {{ $ticket->reseller?->full_name }}</p>
        <p class="text-sm text-white whitespace-pre-wrap">{{ $ticket->message }}</p>
    </div>

    @foreach($ticket->replies as $reply)
    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-4 {{ $reply->author_type === 'admin' ? 'border-cyan-500/40' : '' }}">
        <p class="text-xs text-gray-400 mb-1">{{ $reply->created_at->format('d M Y H:i') }} · {{ $reply->author_type === 'admin' ? 'You (Admin)' : ($ticket->reseller?->full_name ?? 'Reseller') }}</p>
        <p class="text-sm text-white whitespace-pre-wrap">{{ $reply->message }}</p>
    </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        <h3 class="text-sm font-semibold text-white mb-3">Reply</h3>
        <form method="POST" action="{{ route('admin.reseller-tickets.reply', $ticket->id) }}">
            @csrf
            <textarea name="message" rows="4" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white mb-3">{{ old('message') }}</textarea>
            <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-cyan-600 to-blue-600 hover:from-cyan-500 hover:to-blue-500 text-white rounded-xl text-sm">Send Reply</button>
        </form>
    </div>
    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        <h3 class="text-sm font-semibold text-white mb-3">Change Status</h3>
        <form method="POST" action="{{ route('admin.reseller-tickets.status', $ticket->id) }}">
            @csrf
            <select name="status" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white mb-3">
                @foreach(\App\Models\ResellerTicket::STATUSES as $s)
                    <option value="{{ $s }}" @selected($ticket->status === $s)>{{ ucfirst($s) }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-6 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl text-sm">Update Status</button>
        </form>
    </div>
</div>
@endsection
