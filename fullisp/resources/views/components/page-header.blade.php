@props(['title' => null, 'subtitle' => null])
<div class="mb-5 flex flex-wrap items-end justify-between gap-3">
    <div class="min-w-0">
        @if ($title !== null)
            <h1 class="text-xl font-bold tracking-tight text-base-content">{{ $title }}</h1>
        @endif
        @if ($subtitle !== null)
            <p class="mt-1 text-sm text-base-content/60">{{ $subtitle }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
