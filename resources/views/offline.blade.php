{{-- Kept on the phone by public/sw.js. All first aid topics are on this one page, so they open without internet too. --}}
<x-html :title="__('No internet')">
    <main id="main" class="page narrow">
        <x-title :text="__('No internet')"><x-slot:sub>{{ __('Your records open again when the internet is back. First aid and calls work now.') }}</x-slot:sub><x-doodle name="offline"/></x-title>
        {{-- The address is still the one of the page that did not open. An empty link opens exactly this page. --}}
        <a class="btn line wide" href=""><x-icon name="refresh-cw"/>{{ __('Try again') }}</a>
        <a class="call-999" href="tel:999"><x-icon name="phone"/><b>{{ num(999) }}</b><span>{{ __('Ambulance, fire, police. Free, day and night.') }}</span></a>
        @foreach (App\Support\FirstAid::all() as $topic)
            <details class="more">
                <summary><x-icon :name="$topic->icon"/>{{ $topic->title }}</summary>
                <div class="stack">
                    <ol class="steps">@foreach ($topic->do as $step)<li>{{ $step }}</li>@endforeach</ol>
                    <x-aid-clock :topic="$topic"/>
                    <ul class="ticks no">@foreach ($topic->dont as $step)<li><x-icon name="x"/>{{ $step }}</li>@endforeach</ul>
                </div>
            </details>
        @endforeach
    </main>
</x-html>
