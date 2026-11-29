@props(['wrap' => true, 'size' => null, 'zebra' => false])
@php
    $classes = 'table';
    if ($size) $classes .= ' table-'.trim($size);
    if ($zebra) $classes .= ' table-zebra';
@endphp
@if ($wrap)
    <div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-box border border-base-300 bg-base-100 shadow-sm']) }}>
        <table class="{{ $classes }}">{{ $slot }}</table>
    </div>
@else
    <table {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</table>
@endif
