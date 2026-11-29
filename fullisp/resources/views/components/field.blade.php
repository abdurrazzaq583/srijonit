@props(['label' => null, 'hint' => null, 'error' => null, 'required' => false])
<fieldset {{ $attributes->merge(['class' => 'fieldset w-full']) }}>
    @if ($label !== null)
        <legend class="fieldset-legend">
            <span>{{ $label }}</span>@if ($required)<span class="text-error">*</span>@endif
        </legend>
    @endif
    {{ $slot }}
    @if ($error !== null && $error !== '')
        <p class="text-xs font-medium text-error">{{ $error }}</p>
    @elseif ($hint !== null && $hint !== '')
        <p class="fieldset-label">{{ $hint }}</p>
    @endif
</fieldset>
