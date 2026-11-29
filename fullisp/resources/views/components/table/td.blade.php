@props(['align' => null, 'muted' => false])
<td {{ $attributes->merge(['class' => trim(($align ? 'text-'.trim($align).' ' : '').($muted ? 'text-base-content/60' : ''))]) }}>{{ $slot }}</td>
