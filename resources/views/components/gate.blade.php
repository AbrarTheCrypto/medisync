{{-- The pages before the log in: the river on top (on a computer on the left), the form below it --}}
@props(['title'])
<x-html :title="$title" class="gate" sky>
    <x-sky tag="header"><a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/icon.svg') }}" alt="" width="40" height="40">{{ config('app.name') }}</a></x-sky>
    <div class="sheet">
        <main id="main" class="stack">
            <h1>{{ $title }}</h1>
            {{ $slot }}
            <div class="row wrap switches"><x-switches/></div>
        </main>
        <x-maker/>
    </div>
</x-html>
