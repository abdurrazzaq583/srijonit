@props(['size' => 'sm'])
<span {{ $attributes->merge(['class' => 'loading loading-spinner loading-'.trim($size)]) }}></span>
