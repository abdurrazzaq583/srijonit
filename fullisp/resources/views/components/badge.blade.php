@props(['variant' => 'neutral', 'size' => null, 'soft' => false, 'outline' => false, 'dash' => false])
@php
    $classes = 'badge badge-'.trim($variant ?? 'neutral');
    if ($soft) $classes .= ' badge-soft';
    if ($outline) $classes .= ' badge-outline';
    if ($dash) $classes .= ' badge-dash';
    if ($size) $classes .= ' badge-'.trim($size);
@endphp
<span {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</span>
