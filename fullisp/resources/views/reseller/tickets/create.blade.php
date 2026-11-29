@extends('layouts.reseller')
@section('title', 'New Ticket')

@section('content')
<div class="max-w-2xl">
    <h1 class="text-2xl font-bold text-white mb-6">Open a Support Ticket</h1>
    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        <form method="POST" action="{{ route('reseller.tickets.store') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Subject</label>
                <input type="text" name="subject" value="{{ old('subject') }}" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Priority</label>
                <select name="priority" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
                    @foreach(\App\Models\ResellerTicket::PRIORITIES as $p)
                        <option value="{{ $p }}" @selected(old('priority', 'normal') === $p)>{{ ucfirst($p) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-300 mb-1">Message</label>
                <textarea name="message" rows="6" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">{{ old('message') }}</textarea>
            </div>
            <div class="flex gap-3 pt-2">
                <a href="{{ route('reseller.tickets.index') }}" class="px-6 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl text-sm">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-blue-600 to-purple-600 hover:from-blue-500 hover:to-purple-500 text-white rounded-xl text-sm">Submit</button>
            </div>
        </form>
    </div>
</div>
@endsection
