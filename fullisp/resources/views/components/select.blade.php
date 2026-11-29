@props(['error' => false, 'size' => null, 'placeholder' => null])
@php
    $classes = 'select w-full';
    if ($size) $classes .= ' select-'.trim($size);
    if ($error) $classes .= ' select-error';
@endphp
<select {{ $attributes->merge(['class' => $classes]) }}>
    @if ($placeholder !== null)
        <option value="">{{ $placeholder }}</option>
    @endif
    {{ $slot }}
</select>
