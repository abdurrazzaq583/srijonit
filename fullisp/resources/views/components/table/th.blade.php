@props(['align' => 'left'])
<th {{ $attributes->merge(['class' => 'text-'.trim($align).' text-xs font-semibold uppercase tracking-wide text-base-content/60']) }}>{{ $slot }}</th>
