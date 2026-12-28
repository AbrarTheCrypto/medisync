@php
    $can = auth()->user()->can('manage', $person);
    $open = $slots->first(fn ($slot) => in_array($slot->state, ['late', 'due']));
    $next = $slots->firstWhere('state', 'later');
    $words = match (true) {
        $slots->isEmpty() => __('No medicines today'),
        $open?->state === 'due' => __('Time for the '.$open->slot.' medicine'),
        $open?->state === 'late' => __('The '.$open->slot.' medicine is still waiting'),
        $next !== null => __('Next medicine: :time', ['time' => clock($next->at)]),
        default => __('All medicines of today are taken'),
    };
@endphp
<x-app :person="$person" :title="$person->name" nav="today" sky>
    <div id="page" data-live>
        <x-sky :slots="$slots->filter(fn ($slot) => $slot->at->isToday())">
            <header class="hello">
                <div>
                    <p>{{ day(now(), weekday: true) }}</p>
                    <h1>{{ $words }}</h1>
                </div>
                <x-ring :day="$week->last()" count/>
            </header>
        </x-sky>

        <div class="page sheet">
        @if (auth()->user()->easy)<a class="back" href="{{ route('today', $person) }}"><x-icon name="arrow-left"/>{{ __('Easy screen') }}</a>@endif
        <x-sample :person="$person"/>
        <div class="cols">
            <div class="stack">
                @if ($again && $can)<x-again :person="$person" :reading="$again"/>@endif

                @if ($slots->isNotEmpty())
                    <div>@foreach ($slots as $slot)<x-time-card :person="$person" :time="$slot" :can="$can"/>@endforeach</div>
                @endif

                @if ($can && $steps->isNotEmpty())
                    <section class="panel" aria-labelledby="h-steps">
                        <h2 id="h-steps">{{ __('First steps') }}</h2>
                        <ol class="todo">
                            @foreach ($steps as $step)
                                <li class="{{ $step['done'] ? 'done' : '' }}"><x-icon :name="$step['done'] ? 'circle-check' : 'chevron-right'"/>@if ($step['done'])<s>{{ $step['text'] }}</s>@else<a href="{{ $step['url'] }}">{{ $step['text'] }}</a>@endif</li>
                            @endforeach
                        </ol>
                    </section>
                @endif

                @if ($buy->isNotEmpty())
                    <a class="note {{ $buy->contains('state', 'low') && ! $buy->contains('state', 'out') ? 'warn' : 'bad' }}" href="{{ route('stock', $person) }}"><x-icon name="package-plus"/><span class="grow"><b>{{ $buy->count() === 1 ? $buy[0]->medicine->name : trans_choice('{1} :count medicine to buy|[2,*] :count medicines to buy', $buy->count(), ['count' => num($buy->count())]) }}</b><br>{{ $buy->count() === 1 ? App\Support\Stock::inWords($buy[0]) : $buy->pluck('medicine.name')->implode(', ') }}</span><x-icon name="chevron-right"/></a>
                @endif

                <section class="panel" aria-labelledby="h-bp">
                    <div class="row apart">
                        <h2 id="h-bp">{{ __('Blood pressure') }}</h2>
                        @if ($can)<a class="link" href="{{ route('reading.create', $person) }}"><x-icon name="plus"/>{{ __('Write a reading') }}</a>@endif
                    </div>
                    @if ($pressure)
                        <x-result :person="$person" :reading="$pressure"/>
                        <x-bp-chart :person="$person" :readings="$pressures" :days="7" small/>
                    @else
                        <div class="row">@include('doodles.sit')<p class="soft">{{ __('No reading yet. Sit quietly for five minutes, then measure.') }}</p></div>
                    @endif
                </section>

                @if ($sugar)
                    <section class="panel" aria-labelledby="h-sugar">
                        <div class="row apart">
                            <h2 id="h-sugar">{{ __('Sugar') }}</h2>
                            @if ($can)<a class="link" href="{{ route('reading.create', [$person, 'type' => 'sugar']) }}"><x-icon name="plus"/>{{ __('Write a reading') }}</a>@endif
                        </div>
                        <x-result :person="$person" :reading="$sugar"/>
                    </section>
                @endif
            </div>

            <div class="stack">
                @if ($answer)
                    <a class="note" href="{{ route('checkups', $person) }}#checkup-{{ $answer->id }}">
                        <x-icon name="stethoscope"/><span><b>{{ __(':doctor answered', ['doctor' => $answer->doctorName()]) }}</b>@if ($answer->doctor?->isSample()) <span class="tag">{{ __('Example') }}</span>@endif<br>{{ Str::limit($answer->advice, 110) }}</span>
                    </a>
                @endif

                @if ($week->sum('total') || $score)<section class="panel" aria-labelledby="h-week">
                    <h2 id="h-week">{{ __('The last seven days') }}</h2>
                    <x-week :week="$week"/>
                    @if ($score)
                        <p class="row"><span class="score">{{ num($score['score']) }}</span><span class="soft">{{ __('Care score') }}<br><a class="link" href="{{ route('rules') }}#score">{{ __('How is it counted?') }}</a></span></p>
                        <ul class="parts">
                            @foreach (['medicine' => __('Medicines taken'), 'measure' => __('Pressure measured'), 'target' => __('Below the target')] as $part => $label)
                                @if ($score['parts'][$part] !== null)
                                    <li><span>{{ $label }}</span><span class="num">{{ num($score['parts'][$part]) }}%</span><progress max="100" value="{{ $score['parts'][$part] }}">{{ $score['parts'][$part] }}%</progress></li>
                                @endif
                            @endforeach
                        </ul>
                    @endif
                </section>@endif

                @if ($family->isNotEmpty())
                    <section class="panel" aria-labelledby="h-family">
                        <h2 id="h-family">{{ __('Others today') }}</h2>
                        <ul class="lines">
                            @foreach ($family as $one)
                                <li>
                                    <x-face :person="$one->person"/>
                                    <a class="text" href="{{ route('today', $one->person) }}">
                                        <b>{{ $one->person->name }}</b> @if ($one->late)<x-tag is="late"/>@endif<br>
                                        <span class="small soft">{{ $one->total ? __(':taken of :total medicines', ['taken' => num($one->taken), 'total' => num($one->total)]) : __('No medicines') }}@if ($one->pressure), {{ __('Pressure :bp', ['bp' => $one->pressure->inWords()]) }}@endif</span>
                                    </a>
                                    <x-icon name="chevron-right" class="soft"/>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>
        </div>
        </div>
    </div>
</x-app>
