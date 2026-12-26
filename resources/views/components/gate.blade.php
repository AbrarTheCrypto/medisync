{{-- Log in, register and password pages --}}
@props(['title'])
<x-html :title="$title" class="gate">
    <main id="main" class="stack">
        <a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/icon.svg') }}" alt="" width="36" height="36">{{ config('app.name') }}</a>
        <h1>{{ $title }}</h1>
        {{ $slot }}
        <div class="row wrap switches"><x-switches/></div>
    </main>
    <x-maker/>
</x-html>
