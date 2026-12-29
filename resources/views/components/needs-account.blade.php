{{-- In place of a form that reaches other people, for a guest or an account with an unproven address (Middleware/Known) --}}
@props(['guest' => auth()->user()->isGuest()])
<div {{ $attributes->class('note') }}><x-icon name="lock"/><div class="stack tight">
    <p>{{ $slot->isEmpty() ? __('This reaches other people, so it needs an account.') : $slot }} {{ $guest ? __('Everything you have written comes along.') : __('First show that this email address is yours.') }}</p>
    <div class="row wrap"><a class="btn slim" href="{{ route($guest ? 'register' : 'address') }}">{{ $guest ? __('Open an account') : __('Send me a code') }}</a></div>
</div></div>
