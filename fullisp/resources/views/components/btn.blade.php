@props(['variant' => 'primary', 'size' => null, 'href' => null, 'type' => 'button', 'soft' => false, 'outline' => false, 'block' => false, 'circle' => false, 'square' => false])
@php
    $classes = 'btn btn-'.trim($variant ?? 'primary');
    if ($soft) $classes .= ' btn-soft';
    if ($outline) $classes .= ' btn-outline';
    if ($size) $classes .= ' btn-'.trim($size);
    if ($block) $classes .= ' btn-block';
    if ($circle) $classes .= ' btn-circle';
    if ($square) $classes .= ' btn-square';
@endphp
@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</button>
@endif
