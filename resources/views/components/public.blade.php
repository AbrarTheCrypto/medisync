{{-- The frame of the pages that anyone can open --}}
@props(['title' => null, 'description' => null, 'sky' => false])
<x-html :title="$title" :description="$description" :sky="$sky" index>
    <x-demo-bar/>
    <header class="bar top">
        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/icon.svg') }}" alt="" width="36" height="36"><span>{{ config('app.name') }}</span></a>
        <nav class="row end">
            <a class="wide-only" href="{{ route('first-aid') }}">{{ __('First aid') }}</a>
            <a class="wide-only" href="{{ route('rules') }}">{{ __('Rules and sources') }}</a>
            <x-switches round/>
            @auth
                <a class="btn slim" href="{{ auth()->user()->homeUrl() }}">{{ __('Open the app') }}</a>
            @else
                <a class="btn slim" href="{{ route('login') }}">{{ __('Log in') }}</a>
            @endauth
        </nav>
    </header>
    <main id="main" tabindex="-1">{{ $slot }}</main>
    <footer>
        <div class="foot-note">
            <nav class="row wrap" aria-label="{{ __('More pages') }}">
                <a href="{{ route('first-aid') }}">{{ __('First aid') }}</a>
                <a href="{{ route('blood') }}">{{ __('Blood bank') }}</a>
                <a href="{{ route('rules') }}">{{ __('Rules and sources') }}</a>
                <a href="{{ route('rules') }}#privacy">{{ __('Privacy') }}</a>
                @if (App\Http\Controllers\ContactController::open())<a href="{{ route('contact') }}">{{ __('Write to us') }}</a>@endif
                @guest<a href="{{ route('register') }}">{{ __('Open an account') }}</a>@endguest
            </nav>
            <p>{{ __('It helps to keep records and does not replace a doctor. In an emergency call 999.') }}<br>
                {{ __('A Software Development III project (CSE 3292) at Northern University Bangladesh.') }}</p>
        </div>
        <x-maker tag="div"/>
    </footer>
</x-html>
