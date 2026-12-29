{{-- The answer to a reading: what it means, what to do now, and when to measure again --}}
@php
    $can = auth()->user()->can('manage', $person);
    $rules = $reading->type === 'bp' ? App\Support\BloodPressure::class : App\Support\BloodSugar::class;
    $again = $reading->measureAgainAt();
@endphp
<x-app :person="$person" :title="$steps->title" nav="records" focus>
    <div class="page answer {{ $steps->call ? 'urgent' : '' }}" id="page" data-alert="{{ $steps->alert ?? 0 }}">
        <a class="back" href="{{ route('today', $person) }}"><x-icon name="arrow-left"/>{{ $person->name }}</a>

        <header class="verdict is-{{ $reading->group() }}">
            <p>{{ $reading->type === 'bp' ? __('Blood pressure') : __('Sugar') }}, {{ nearDay($reading->taken_at) }}, {{ clock($reading->taken_at) }}</p>
            <p class="reading">@if ($reading->type === 'bp'){{ num($reading->systolic) }}<i>/</i>{{ num($reading->diastolic) }}@else{{ num($reading->value) }} <small>mmol/L</small>@endif</p>
            <h1>{{ $steps->title }}</h1>
            <ol class="scale" aria-label="{{ __('From low to dangerous') }}">
                @foreach ($rules::GROUPS as $group)<li class="is-{{ $group }}" @if ($group === $reading->group()) aria-current="true" @endif><span>{{ $rules::label($group) }}</span></li>@endforeach
            </ol>
        </header>

        @if ($average)
            <p class="note"><x-icon name="activity"/><span>{{ __('This is the second measurement. The average of both is :bp. Tell the doctor this number.', ['bp' => num($average['systolic'].'/'.$average['diastolic'])]) }}</span></p>
        @endif
        @if ($steps->call)<x-danger :signs="$steps->danger" first/>@endif
        <x-says :person="$person" :reading="$reading"/>

        <div class="cols">
            <div class="stack">
                <section aria-labelledby="h-now">
                    <h2 id="h-now">{{ $reading->taken_at->gt(now()->subHours(2)) ? __('Do this now') : __('With a number like this') }}</h2>      {{-- an old one was opened from the records --}}
                    <ol class="steps">@foreach ($steps->now as $step)<li>{{ $step }}</li>@endforeach</ol>
                </section>
                @if ($reading->hasOddPulse())
                    <p class="note warn"><x-icon name="heart-pulse"/><span>{{ __('The pulse is :pulse. Sit quietly for five minutes and measure again. If it stays under 50 or over 120, or with dizziness, call a doctor today.', ['pulse' => num($reading->pulse)]) }}</span></p>
                @endif
                @if ($again && $can)<x-again :person="$person" :reading="$reading"/>@endif
                <section aria-labelledby="h-home">
                    <h2 id="h-home">{{ __('What helps at home') }}</h2>
                    <ul class="ticks">@foreach ($steps->home as $step)<li><x-icon name="check"/>{{ $step }}</li>@endforeach</ul>
                </section>
            </div>
            <div class="stack">
                <section aria-labelledby="h-dont">
                    <h2 id="h-dont">{{ __('Do not do this') }}</h2>
                    <ul class="ticks no">@foreach ($steps->dont as $step)<li><x-icon name="x"/>{{ $step }}</li>@endforeach</ul>
                </section>
                @unless ($steps->call)<x-danger :signs="$steps->danger"/>@endunless
                <p class="note"><x-icon name="calendar-days"/><span>{{ $steps->later }}</span></p>
            </div>
        </div>

        <footer class="row wrap">
            <a class="btn" href="{{ route('today', $person) }}">{{ __('All right') }}</a>
            <a class="btn line" href="{{ route('checkups', $person) }}"><x-icon name="stethoscope"/>{{ __('Ask a doctor') }}</a>
            @if ($can)
                <form method="post" action="{{ route('reading.destroy', [$person, $reading]) }}">@csrf @method('delete')<button class="link"><x-icon name="undo-2"/>{{ __('I typed it wrong, remove it') }}</button></form>
            @endif
        </footer>
        <p class="small soft">{{ __('General advice for adults, not a diagnosis. Your doctor knows you better.') }} <a href="{{ route('rules') }}#sources">{{ __('Where the rules come from') }}</a></p>
    </div>
</x-app>
