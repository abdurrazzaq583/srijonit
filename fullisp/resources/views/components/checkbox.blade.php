@props(['label' => null, 'error' => false])
<input type="checkbox" {{ $attributes->merge(['class' => 'checkbox'.($error ? ' checkbox-error' : '')]) }}>
@if ($label !== null)
    <span class="text-sm text-base-content/80">{{ $label }}</span>
@endif
