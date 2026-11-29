@extends('layouts.superadmin')

@section('title', $package->exists ? 'Edit Package' : 'New Package')

@section('breadcrumb')
    <span class="text-gray-500">Super Admin</span>
    <span class="text-gray-600">/</span>
    <a href="{{ route('sa.isp-packages.index') }}" class="text-gray-500 hover:text-gray-300">ISP Packages</a>
    <span class="text-gray-600">/</span>
    <span>{{ $package->exists ? 'Edit' : 'New' }}</span>
@endsection

@section('content')
    <div class="max-w-2xl">
        <div class="mb-6">
            <h1 class="text-2xl font-bold text-white">{{ $package->exists ? 'Edit Package' : 'New Package' }}</h1>
            <p class="text-sm text-gray-400 mt-1">A package defines the user limit and monthly price an ISP admin gets when they pick it.</p>
        </div>

        <form method="POST"
            action="{{ $package->exists ? route('sa.isp-packages.update', $package->id) : route('sa.isp-packages.store') }}"
            class="bg-gray-800/50 backdrop-blur border border-gray-700/50 rounded-xl overflow-hidden">
            @csrf
            @if ($package->exists)
                @method('PUT')
            @endif

            <div class="p-6 space-y-5">
                <div>
                    <label for="name" class="block text-sm font-medium text-gray-300 mb-1.5">Package name</label>
                    <input type="text" id="name" name="name" value="{{ old('name', $package->name) }}" required placeholder="e.g. P1"
                        class="w-full px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                    @error('name')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="user_limit" class="block text-sm font-medium text-gray-300 mb-1.5">User limit</label>
                        <input type="number" id="user_limit" name="user_limit" value="{{ old('user_limit', $package->user_limit) }}" required min="1"
                            class="w-full px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                        @error('user_limit')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="price" class="block text-sm font-medium text-gray-300 mb-1.5">Price / month (TK)</label>
                        <input type="number" id="price" name="price" value="{{ old('price', $package->price) }}" required min="0" step="0.01"
                            class="w-full px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                        @error('price')<p class="mt-1 text-xs text-rose-400">{{ $message }}</p>@enderror
                    </div>
                </div>

                <div>
                    <label for="description" class="block text-sm font-medium text-gray-300 mb-1.5">Description <span class="text-gray-500 font-normal">(optional)</span></label>
                    <input type="text" id="description" name="description" value="{{ old('description', $package->description) }}" placeholder="e.g. 100 users"
                        class="w-full px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                    <div>
                        <label for="sort_order" class="block text-sm font-medium text-gray-300 mb-1.5">Sort order</label>
                        <input type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $package->sort_order ?? 0) }}" min="0"
                            class="w-full px-4 py-2.5 bg-gray-900 border border-gray-700 rounded-xl text-sm text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50">
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-3 p-3 bg-gray-900/50 border border-gray-700/50 rounded-xl cursor-pointer w-full">
                            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $package->is_active ?? true))
                                class="w-4 h-4 rounded border-gray-600 bg-gray-900 text-indigo-500 focus:ring-indigo-500/50 focus:ring-offset-0">
                            <span class="text-sm text-gray-300">Active (shown to new ISPs)</span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="px-6 py-4 border-t border-gray-700/50 flex items-center justify-end gap-3">
                <a href="{{ route('sa.isp-packages.index') }}" class="px-4 py-2 text-sm text-gray-400 hover:text-white transition-colors">Cancel</a>
                <button type="submit" class="px-6 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white text-sm font-semibold rounded-xl transition-all">
                    {{ $package->exists ? 'Save changes' : 'Create package' }}
                </button>
            </div>
        </form>

        @if ($package->exists)
            <p class="mt-3 text-xs text-gray-500">Saving applies the new user limit and price to every admin currently on this package.</p>
        @endif
    </div>
@endsection
