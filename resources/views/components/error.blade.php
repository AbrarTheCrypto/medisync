{{-- What went wrong and what to do now. art is a drawing from <x-doodle>. --}}
@props(['title', 'text', 'art' => 'box'])
<x-html :title="$title">
    <main id="main" class="page narrow">
        <div class="empty lonely">
            <x-doodle :name="$art"/>
            <h1>{{ $title }}</h1>
            <p>{{ $text }}</p>
            <a class="btn" href="{{ rescue(fn () => auth()->user()?->homeUrl(), report: false) ?? route('home') }}">{{ __('Go to the first page') }}</a>
        </div>
    </main>
</x-html>
