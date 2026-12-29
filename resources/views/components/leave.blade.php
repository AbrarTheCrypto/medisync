{{-- The last line of the menu. A guest has nothing to log out from: leaving deletes what he has written. --}}
@if (auth()->user()->isGuest())
    <a {{ $attributes }} href="{{ route('login') }}"><x-icon name="user-round"/>{{ __('Log in') }}</a>
    <form method="post" action="{{ route('logout') }}" data-ask="{{ __('Delete everything you have written and leave?') }}">@csrf<button {{ $attributes }}><x-icon name="trash-2"/>{{ __('Delete and leave') }}</button></form>
@else
    <form method="post" action="{{ route('logout') }}">@csrf<button {{ $attributes }}><x-icon name="log-out"/>{{ __('Log out') }}</button></form>
@endif
