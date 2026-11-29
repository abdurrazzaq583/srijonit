@props(['lift' => false, 'size' => null])
@php
    $classes = 'tabs '.($lift ? 'tabs-lift ' : 'tabs-border ').($size ? 'tabs-'.trim($size) : '');
@endphp
<div role="tablist" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</div>
