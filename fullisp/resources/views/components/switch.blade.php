@props(['label' => null])
<label class="inline-flex cursor-pointer items-center gap-3">
    <input type="checkbox" {{ $attributes->merge(['class' => 'switch switch-primary']) }}>
    @if ($label !== null)
        <span class="text-sm text-base-content/80">{{ $label }}</span>
    @else
        {{ $slot }}
    @endif
</label>
