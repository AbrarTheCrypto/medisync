{{-- The frame for doctors and the admin --}}
@props(['title'])
<x-html :title="$title" class="staff">
    <x-demo-bar/>
    <div class="body">
        <header class="bar top">
            <a class="brand" href="{{ auth()->user()->homeUrl() }}" aria-label="{{ config('app.name') }}"><img src="{{ asset('img/icon.svg') }}" alt="" width="36" height="36"><span>{{ config('app.name') }}</span></a>
            <div class="row end">
                <x-switches round/>
                <button class="who" type="button" popovertarget="menu"><x-icon name="user-round"/><span>{{ auth()->user()->name }}</span></button>
                <div class="menu right" id="menu" popover>
                    <a class="item" href="{{ route('account') }}"><x-icon name="settings"/>{{ __('Settings') }}</a>
                    <form method="post" action="{{ route('logout') }}">@csrf<button class="item"><x-icon name="log-out"/>{{ __('Log out') }}</button></form>
                </div>
            </div>
        </header>
        <main id="main" tabindex="-1">{{ $slot }}</main>
        <x-maker/>
    </div>
</x-html>
