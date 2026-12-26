{{-- The easy screen: the Today page for somebody who does not read much. The settings turn it on for an account, PersonController::easy. --}}
@php
    $can = auth()->user()->can('manage', $person);
    $tiles = [
        ...($can ? [
            ['heart-pulse', __('Write pressure'), route('reading.create', $person)],
            ['droplet', __('Write sugar'), route('reading.create', [$person, 'type' => 'sugar'])],
            ['thermometer', __('I feel unwell'), route('reading.create', [$person, 'type' => 'symptom'])],
        ] : []),
        ['phone', __('Call for help'), route('emergency', $person)],
    ];
@endphp
<x-app :person="$person" :title="$person->name" easy sky>
    <div id="page" data-live>
    <x-sky>
        <header class="hello">
            <h1>{{ now()->dayName }}<br>{{ day(now()) }}</h1>
            <x-ring :day="$day" count/>
        </header>
    </x-sky>
    <div class="page sheet stack">
        <x-sample :person="$person"/>
        @if ($again && $can)<x-again :person="$person" :reading="$again"/>@endif

        @forelse ($open as $slot)
            <x-time-card :person="$person" :time="$slot" :can="$can" :button="$slot->total > 1 ? __('I took them') : __('I took it')"/>
        @empty
            <section class="now-card is-later" aria-labelledby="h-next">
                @if ($next)
                    <header><h2 id="h-next">{{ __('Next medicine') }}</h2>@unless ($next->at->isToday())<span class="soft">{{ __('Tomorrow') }}</span>@endunless</header>
                    <p class="when">{{ clock($next->at) }}</p>
                    <x-pills :person="$person" :time="$next" :can="false"/>
                @else
                    <h2 id="h-next">{{ __('No medicines today') }}</h2>
                @endif
            </section>
        @endforelse

        @if ($pressure)
            <section class="last is-{{ $pressure->group() }}" aria-labelledby="h-last">
                {{-- "High pressure, stage 2" is only "High pressure" here. --}}
                <h2 id="h-last"><x-tag :is="$pressure->group()" :text="Str::before($pressure->steps()->title, ',')"/></h2>
                <x-result :person="$person" :reading="$pressure" easy/>
            </section>
        @endif

        <ul class="tiles">
            @foreach ($tiles as [$icon, $words, $url])<li><a href="{{ $url }}"><x-icon :name="$icon"/>{{ $words }}</a></li>@endforeach
        </ul>

        @if ($contact)<a class="btn big wide" href="tel:{{ preg_replace('/[^+0-9]/', '', $contact->phone) }}"><x-icon name="phone"/>{{ __('Call :name', ['name' => $contact->name]) }}</a>@endif

        <a class="link" href="{{ route('today', [$person, 'full' => 1]) }}">{{ __('Show everything') }}</a>
    </div>
    </div>
</x-app>
