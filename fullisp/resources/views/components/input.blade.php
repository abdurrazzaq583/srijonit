@props(['error' => false, 'size' => null])
@php
    $classes = 'input w-full';
    if ($size) $classes .= ' input-'.trim($size);
    if ($error) $classes .= ' input-error';
@endphp
<input {{ $attributes->merge(['class' => $classes]) }}>
