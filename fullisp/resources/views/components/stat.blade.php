@props(['title' => null, 'value' => null, 'variant' => null, 'icon' => null])
<div {{ $attributes->merge(['class' => 'stat rounded-box border border-base-300 bg-base-100 shadow-sm']) }}>
    @isset($figure)
        <div class="stat-figure text-base-content/40">{{ $figure }}</div>
    @endisset
    @if ($title !== null)
        <div class="stat-title">{{ $title }}</div>
    @endif
    @if ($value !== null)
        <div class="stat-value text-2xl{{ $variant ? ' text-'.$variant : '' }}">{{ $value }}</div>
    @endif
    @isset($desc)
        <div class="stat-desc">{{ $desc }}</div>
    @endisset
    {{ $slot }}
</div>
