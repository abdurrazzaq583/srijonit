@if (session('success'))
    <div class="mb-6" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 6000)">
        <x-alert type="success" soft>{{ session('success') }}</x-alert>
    </div>
@endif

@if (session('warning'))
    <div class="mb-6" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)">
        <x-alert type="warning" soft>{{ session('warning') }}</x-alert>
    </div>
@endif

@if (session('error'))
    <div class="mb-6" x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 8000)">
        <x-alert type="error" soft>{{ session('error') }}</x-alert>
    </div>
@endif

@if ($errors->any())
    <div class="mb-6">
        <x-alert type="warning" soft>
            <div>
                <p class="font-medium">Please fix the following:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </x-alert>
    </div>
@endif
