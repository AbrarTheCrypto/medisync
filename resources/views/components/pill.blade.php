{{-- One tablet in its real shape and colour --}}
@props(['shape' => 'round', 'colour' => 'white'])
<svg {{ $attributes->class(['pill', 'c-'.$colour]) }} viewBox="0 0 48 48" aria-hidden="true">
    @if ($shape === 'capsule')
        <g transform="rotate(-38 24 24)"><path class="body" d="M24 14.5H14a9.5 9.5 0 0 0 0 19h10z"/><path class="cap" d="M24 14.5h10a9.5 9.5 0 0 1 0 19H24z"/><rect class="light" x="10" y="18" width="26" height="3.6" rx="1.8"/></g>
    @elseif ($shape === 'oval')
        <g transform="rotate(-24 24 24)"><rect class="body" x="5" y="13.5" width="38" height="21" rx="10.5"/><path class="score" d="M24 17v14"/><rect class="light" x="12" y="17" width="18" height="3.4" rx="1.7"/></g>
    @else
        <circle class="body" cx="24" cy="24" r="16.5"/><path class="score" d="M12.5 26.5 35.5 21.5"/><path class="light" d="M13 20a12 12 0 0 1 12-8.5q2 .3 1 1.8-8 1-11 7.5-1.6 1-2-.8z"/>
    @endif
</svg>
