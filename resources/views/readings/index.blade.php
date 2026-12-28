@php
    $can = auth()->user()->can('manage', $person);
    $names = ['bp' => __('Pressure'), 'sugar' => __('Sugar'), 'weight' => __('Weight'), 'symptom' => __('Symptoms')];
    $byDay = $readings->groupBy(fn ($r) => $r->taken_at->toDateString());
@endphp
<x-app :person="$person" :title="__('Records')" nav="records">
    <div class="page" id="page">
        <x-title :text="__('Records')">
            @if ($can)<a class="btn" href="{{ route('reading.create', [$person, 'type' => $type]) }}"><x-icon name="plus"/>{{ __('Write a reading') }}</a>@endif
        </x-title>

        <div class="filters">
            <nav class="pick" data-glide="records" aria-label="{{ __('What to show') }}">
                @foreach ($names as $key => $name)<a href="{{ route('records', [$person, 'type' => $key, 'days' => $days]) }}" @if ($key === $type) aria-current="page" @endif>{{ $name }}</a>@endforeach
            </nav>
            <nav class="pick" data-glide="days" aria-label="{{ __('How many days') }}">
                @foreach ([7, 30, 90] as $n)<a href="{{ route('records', [$person, 'type' => $type, 'days' => $n]) }}" @if ($n === $days) aria-current="page" @endif>{{ __(':n days', ['n' => num($n)]) }}</a>@endforeach
            </nav>
        </div>

        @if ($readings->isEmpty())
            <div class="empty">
                @include('doodles.records')
                <h2>{{ __('Nothing here yet') }}</h2>
                <p>{{ __('Readings of the last :n days show up here as a chart and a list.', ['n' => num($days)]) }}</p>
                @if ($can)<a class="btn" href="{{ route('reading.create', [$person, 'type' => $type]) }}">{{ __('Write the first one') }}</a>@endif
            </div>
        @else
            <div class="cols">
                <div class="stack">
                    @if ($type === 'bp')
                        <x-bp-chart :person="$person" :readings="$readings" :days="$days"/>
                    @elseif ($type !== 'symptom' && $readings->count() > 1)
                        <figure class="chart" data-chart="line" data-height="220" data-points="{{ json_encode(App\Support\Chart::line($readings), JSON_UNESCAPED_UNICODE) }}">
                            <figcaption class="readout" aria-live="polite"></figcaption>
                            <svg role="img" aria-label="{{ $names[$type] }}"></svg>
                        </figure>
                    @endif

                    <section class="panel" aria-labelledby="h-list">
                        <h2 id="h-list">{{ __('All of them') }}</h2>
                        @foreach ($byDay->take(7) as $group)<x-record-day :person="$person" :readings="$group" :can="$can"/>@endforeach
                        @if ($byDay->count() > 7)
                            <details class="more">
                                <summary>{{ __('Show :n older days', ['n' => num($byDay->count() - 7)]) }}</summary>
                                <div>@foreach ($byDay->skip(7) as $group)<x-record-day :person="$person" :readings="$group" :can="$can"/>@endforeach</div>
                            </details>
                        @endif
                    </section>
                </div>

                <div class="stack">
                    @if ($type === 'bp')
                        <section class="panel" aria-labelledby="h-avg">
                            <h2 id="h-avg">{{ __('Averages') }}</h2>
                            <dl class="stats">
                                <div><dt>{{ __(':n days', ['n' => num($days)]) }}</dt><dd>{{ num($average['systolic'].'/'.$average['diastolic']) }}</dd></div>
                                <div><dt>{{ __('Below the target') }}</dt><dd>{{ num((int) round($atTarget / $readings->count() * 100)) }}%</dd></div>
                                @if ($morning)<div><dt>{{ __('Mornings') }}</dt><dd>{{ num($morning['systolic'].'/'.$morning['diastolic']) }}</dd></div>@endif
                                @if ($evening)<div><dt>{{ __('Evenings') }}</dt><dd>{{ num($evening['systolic'].'/'.$evening['diastolic']) }}</dd></div>@endif
                            </dl>
                        </section>
                    @endif
                    <a class="link" href="{{ route('report', $person) }}"><x-icon name="file-text"/>{{ __('Report for a doctor') }}</a>
                    <a class="link" href="{{ route('records.export', $person) }}" download><x-icon name="download"/>{{ __('All records for Excel') }}</a>
                </div>
            </div>
        @endif
    </div>
</x-app>
