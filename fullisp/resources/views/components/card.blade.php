@props(['title' => null, 'subtitle' => null, 'bordered' => true, 'pad' => true, 'flush' => false])
<section {{ $attributes->merge(['class' => 'card bg-base-100 shadow-sm'.($bordered ? ' border border-base-300' : '')]) }}>
    @if ($title !== null || $subtitle !== null || isset($actions))
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-base-300 px-5 py-4">
            <div class="min-w-0">
                @if ($title !== null)
                    <h3 class="text-sm font-semibold text-base-content">{{ $title }}</h3>
                @endif
                @if ($subtitle !== null)
                    <p class="mt-0.5 text-xs text-base-content/60">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </div>
    @endif
    <div class="{{ $pad && ! $flush ? 'p-5' : '' }}">{{ $slot }}</div>
</section>
