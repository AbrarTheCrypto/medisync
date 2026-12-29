{{-- A drawing from 99doodle.com (free licence, public/doodles.svg): box, offline, safe, mail or search. It takes the colour of the text, so it fits the light and the dark look. --}}
@props(['name'])
<svg {{ $attributes->class('doodle') }} aria-hidden="true"><use href="{{ asset('doodles.svg') }}#{{ $name }}"/></svg>
