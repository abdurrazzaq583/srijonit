@extends('layouts.reseller')
@section('title', 'Add Staff')

@section('content')
<div class="max-w-3xl mx-auto">
    <h1 class="text-2xl font-bold text-white mb-6">Add Staff</h1>

    <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700/50 rounded-2xl p-6">
        <form method="POST" action="{{ route('reseller.staff.store') }}" class="space-y-4">
            @csrf
            @include('reseller.staff._form', ['member' => null])
            <div class="flex gap-3 pt-2">
                <a href="{{ route('reseller.staff.index') }}" class="px-6 py-2.5 bg-gray-700 hover:bg-gray-600 text-white rounded-xl">Cancel</a>
                <button type="submit" class="px-6 py-2.5 bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white rounded-xl font-medium">Create Staff</button>
            </div>
        </form>
    </div>
</div>
@endsection
