@props(['src' => null, 'name' => '', 'size' => 'w-8'])
<div {{ $attributes->merge(['class' => 'avatar placeholder']) }}>
    <div class="{{ $size }} rounded-full bg-primary text-primary-content">
        @if ($src)
            <img src="{{ $src }}" alt="{{ $name }}" class="h-full w-full object-cover">
        @else
            <span class="text-sm font-bold">{{ strtoupper(mb_substr($name ?: '?', 0, 1)) }}</span>
        @endif
    </div>
</div>
