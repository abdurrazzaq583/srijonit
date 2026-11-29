@extends('layouts.admin')

@section('title', 'PPPoE Setting')

@section('content')
<div class="space-y-6">
    <x-page-header title="PPPoE Setting" subtitle="Global invoicing rules and PPPoE / Client ID generator defaults">
        <x-slot:actions>
            <x-btn href="{{ route('admin.pppoe.clients.index') }}" variant="neutral" outline>Back to clients</x-btn>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('admin.pppoe.settings.update') }}" class="space-y-6">
        @csrf

        <x-card title="Invoicing Method & Cycle Engine Rules">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <x-field label="Default Activation Date (Past or Present)" hint="Past date dile auto puroner invoice toiri hobe.">
                    <x-input type="date" name="activation_date" value="{{ old('activation_date', $settings->activation_date?->format('Y-m-d')) }}" />
                    @error('activation_date')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>

                <x-field label="Invoicing Method Rule" required>
                    <x-select name="invoicing_method" required>
                        <option value="prorata" @selected(old('invoicing_method', $settings->invoicing_method) === 'prorata')>Rule 1: Pro-rata / Partial Month (1st Day Cycle)</option>
                        <option value="fulled" @selected(old('invoicing_method', $settings->invoicing_method) === 'fulled')>Rule 2: Full Monthly Same Day Cycle (Anniversary)</option>
                    </x-select>
                    @error('invoicing_method')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>

                <x-field label="Cycle Fixed Invoice Day">
                    <x-select name="cycle_day">
                        @for ($day = 1; $day <= 28; $day++)
                            <option value="{{ $day }}" @selected((int) old('cycle_day', $settings->cycle_day) === $day)>{{ $day }} of Month</option>
                        @endfor
                    </x-select>
                    @error('cycle_day')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>
            </div>
        </x-card>

        <x-card title="PPPoE & Client ID Generator Rules">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                <x-field label="PPPoE User Prefix">
                    <x-input type="text" name="pppoe_prefix" maxlength="50" value="{{ old('pppoe_prefix', $settings->pppoe_prefix) }}" placeholder="e.g. net_" />
                    @error('pppoe_prefix')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>

                <x-field label="PPPoE User Suffix">
                    <x-input type="text" name="pppoe_suffix" maxlength="50" value="{{ old('pppoe_suffix', $settings->pppoe_suffix) }}" placeholder="e.g. @isp" />
                    @error('pppoe_suffix')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>

                <x-field label="Default Password" required>
                    <x-input type="text" name="default_password" maxlength="100" value="{{ old('default_password', $settings->default_password) }}" />
                    @error('default_password')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>

                <x-field label="Client ID Generation Mode">
                    <x-select name="client_id_mode">
                        <option value="suggest_editable" @selected(old('client_id_mode', $settings->client_id_mode) === 'suggest_editable')>Auto Suggest (Editable / Overwrite)</option>
                        <option value="auto_locked" @selected(old('client_id_mode', $settings->client_id_mode) === 'auto_locked')>Auto Generate (Locked / Readonly)</option>
                        <option value="manual" @selected(old('client_id_mode', $settings->client_id_mode) === 'manual')>Manual (Blank)</option>
                    </x-select>
                    @error('client_id_mode')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>

                <x-field label="ID Prefix">
                    <x-input type="text" name="id_prefix" maxlength="50" value="{{ old('id_prefix', $settings->id_prefix) }}" placeholder="e.g. CL-" />
                    @error('id_prefix')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>

                <x-field label="ID Suffix">
                    <x-input type="text" name="id_suffix" maxlength="50" value="{{ old('id_suffix', $settings->id_suffix) }}" placeholder="e.g. -BD" />
                    @error('id_suffix')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
                </x-field>
            </div>

            <div class="mt-4 rounded-box border border-base-300 bg-base-200 px-4 py-3 text-xs">
                Next suggested client ID:
                <span class="font-mono text-primary">{{ $settings->nextClientId((int) \App\Models\PppoeUser::max('id') + 1001) }}</span>
                &middot; New PPPoE usernames are created as
                <span class="font-mono text-primary">{{ $settings->pppoe_prefix }}username{{ $settings->pppoe_suffix }}</span>
            </div>
        </x-card>

        <div class="flex justify-end">
            <x-btn type="submit">Save Global Settings</x-btn>
        </div>
    </form>
</div>
@endsection
