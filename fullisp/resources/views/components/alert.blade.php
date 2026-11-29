@props(['type' => null, 'soft' => false, 'outline' => false, 'dash' => false])
@php
    $classes = 'alert';
    if ($type) $classes .= ' alert-'.trim($type);
    if ($soft) $classes .= ' alert-soft';
    if ($outline) $classes .= ' alert-outline';
    if ($dash) $classes .= ' alert-dash';
@endphp
<div role="alert" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</div>
