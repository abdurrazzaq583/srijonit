@props(['error' => false, 'size' => null, 'rows' => 3])
@php
    $classes = 'textarea w-full';
    if ($size) $classes .= ' textarea-'.trim($size);
    if ($error) $classes .= ' textarea-error';
@endphp
<textarea {{ $attributes->merge(['class' => $classes, 'rows' => $rows]) }}>{{ $slot }}</textarea>
