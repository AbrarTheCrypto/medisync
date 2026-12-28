{{-- What went wrong and what to do now, with a drawing from resources/views/doodles --}}
@props(['title', 'text', 'doodle'])
<x-html :title="$title">
    <main id="main" class="page narrow">
        <div class="empty lonely">
            @include("doodles.$doodle")
            <h1>{{ $title }}</h1>
            <p>{{ $text }}</p>
            <a class="btn" href="{{ rescue(fn () => auth()->user()?->homeUrl(), report: false) ?? route('home') }}">{{ __('Go to the first page') }}</a>
        </div>
    </main>
</x-html>
