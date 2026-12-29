{{-- "Use it now": one tap, no name, no address. Not for somebody who already does. --}}
@props(['text' => __('Use it now, without an account')])
@guest<form method="post" action="{{ route('start') }}">@csrf<button {{ $attributes->class('btn big') }}>{{ $text }}</button></form>@endguest
