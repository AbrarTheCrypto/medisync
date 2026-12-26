<x-open :title="$topic->title" :description="$topic->line" nav="first-aid">
    <article class="page narrow-ish topic" id="page" data-alert="{{ $topic->call ? 3 : 0 }}">       {{-- only heard when a symptom like chest pain leads here --}}
        <a class="back" href="{{ route('first-aid') }}"><x-icon name="arrow-left"/>{{ __('First aid and health tips') }}</a>
        <header>
            <h1><x-icon :name="$topic->icon"/>{{ $topic->title }}</h1>
            <p>{{ $topic->line }}</p>
        </header>
        @if ($topic->call)<a class="btn red big wide" href="tel:999"><x-icon name="phone"/>{{ __('Call 999') }}</a>@endif

        <div class="cols">
            <section aria-labelledby="h-do">
                <h2 id="h-do">{{ $topic->group === 'daily' ? __('Good habits') : __('What to do') }}</h2>
                <ol class="steps">@foreach ($topic->do as $step)<li>{{ $step }}</li>@endforeach</ol>
                <div class="row wrap">
                    <x-aid-clock :topic="$topic"/>
                    <button class="btn line" type="button" hidden data-listen="{{ $topic->title }}। {{ implode(' ', $topic->do) }}"><x-icon name="volume-2"/>{{ __('Read it to me') }}</button>
                </div>
            </section>
            <div class="stack">
                @if ($topic->signs)
                    <section aria-labelledby="h-signs"><h2 id="h-signs">{{ __('How to know it') }}</h2><ul class="ticks">@foreach ($topic->signs as $sign)<li><x-icon name="eye"/>{{ $sign }}</li>@endforeach</ul></section>
                @endif
                <section aria-labelledby="h-dont"><h2 id="h-dont">{{ __('Do not do this') }}</h2><ul class="ticks no">@foreach ($topic->dont as $step)<li><x-icon name="x"/>{{ $step }}</li>@endforeach</ul></section>
                @isset($topic->hospital)<p class="note warn"><x-icon name="hospital"/><span>{{ $topic->hospital }}</span></p>@endisset
            </div>
        </div>

        <footer class="small soft">
            <p>{{ __('Written in simple words from these guidelines. A doctor has not checked our wording yet.') }}</p>
            <ul>@foreach ($topic->sources as $name => $url)<li><a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $name }}</a></li>@endforeach</ul>
        </footer>
    </article>
</x-open>
