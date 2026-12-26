@props(['name'])
<svg {{ $attributes->class('icon') }} aria-hidden="true"><use href="{{ asset('icons.svg') }}#{{ $name }}"/></svg>
