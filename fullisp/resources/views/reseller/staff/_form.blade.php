@php($member = $member ?? null)

@if ($errors->any())
    <div class="mb-4 p-4 bg-red-500/10 border border-red-500/30 rounded-xl"><p class="text-sm text-red-400">{{ $errors->first() }}</p></div>
@endif

<div class="grid grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-gray-300 mb-1">Name *</label>
        <input type="text" name="name" value="{{ old('name', $member->name ?? '') }}" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-300 mb-1">Username *</label>
        <input type="text" name="username" value="{{ old('username', $member->username ?? '') }}" required class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-300 mb-1">Email</label>
        <input type="email" name="email" value="{{ old('email', $member->email ?? '') }}" class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
    </div>
    <div>
        <label class="block text-sm font-medium text-gray-300 mb-1">Password {{ $member ? '(blank = keep)' : '*' }}</label>
        <input type="password" name="password" minlength="6" {{ $member ? '' : 'required' }} class="w-full px-4 py-2.5 bg-gray-900/50 border border-gray-600/50 rounded-xl text-white">
    </div>
</div>

<div class="pt-4 border-t border-gray-700/50 mt-4">
    <label class="block text-sm font-medium text-gray-300 mb-3">Allowed Modules</label>
    <div class="grid grid-cols-2 gap-2">
        @foreach(config('saas.reseller_modules', []) as $module => $label)
            @continue($module === 'staff')
            <label class="flex items-center text-sm text-gray-300">
                <input type="checkbox" name="modules[]" value="{{ $module }}" @checked(old('modules', $member->permissions['modules'] ?? []) ? in_array($module, old('modules', $member->permissions['modules'] ?? [])) : true) class="mr-2"> {{ $label }}
            </label>
        @endforeach
    </div>
</div>

<div class="pt-4 border-t border-gray-700/50 mt-4">
    <label class="block text-sm font-medium text-gray-300 mb-3">Allowed Actions</label>
    <div class="grid grid-cols-2 gap-4">
        @foreach(config('saas.reseller_actions') as $module => $actions)
            @continue($module === 'staff')
            <div class="bg-gray-900 p-3 rounded-lg">
                <h4 class="text-xs font-bold text-gray-400 uppercase mb-2">{{ $module }}</h4>
                @foreach($actions as $action)
                    <label class="flex items-center text-sm text-gray-300">
                        <input type="checkbox" name="actions[{{ $module }}][]" value="{{ $action }}"
                            {{ (isset($member->permissions['actions'][$module]) && in_array($action, $member->permissions['actions'][$module])) ? 'checked' : (empty($member->permissions['actions']) ? 'checked' : '') }}
                            class="mr-2"> {{ ucfirst($action) }}
                    </label>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
