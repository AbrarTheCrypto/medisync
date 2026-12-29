@php $can = auth()->user()->can('manage', $person); @endphp
<x-app :person="$person" :title="__('Medicines')" nav="medicines">
    <div class="page" id="page">
        <x-title :text="__('Medicines')"/>
        <x-medicine-nav :person="$person" now="medicines"/>

        @if ($can)
            <div class="two-ways">
                <a class="btn sun" href="{{ route('prescription', $person) }}"><x-icon name="camera"/>{{ __('Photo of a prescription') }}</a>
                <a class="btn line" href="{{ route('medicine.create', $person) }}"><x-icon name="plus"/>{{ __('Write a medicine') }}</a>
            </div>
        @endif

        @if ($active->isEmpty())
            <div class="empty">
                <x-ring :parts="['wait', 'wait', 'wait', 'wait']"/>
                <h2>{{ __('No medicines yet') }}</h2>
                <p>{{ __('Write a medicine the way it is on the prescription, like 1+0+1. Every dose fills a part of the ring.') }}</p>
            </div>
        @else
            <ul class="meds">
                @foreach ($active as $medicine)
                    @php $tablets = $stock[$medicine->id]; @endphp
                    <li id="medicine-{{ $medicine->id }}">
                        <a @if ($can) href="{{ route('medicine.edit', [$person, $medicine]) }}" @endif>
                            <x-pill :shape="$medicine->shape" :colour="$medicine->colour"/>
                            <span class="grow">
                                <b>{{ $medicine->name }}</b><br>
                                @if ($about = implode(', ', array_filter([
                                    $medicine->every > 1 ? __('every.'.$medicine->every) : null,
                                    $medicine->food !== 'any' ? __('food.'.$medicine->food) : null,
                                    $medicine->every > 1 && ! $medicine->ends_at?->lte($medicine->nextDay()) ? __('Next: :day', ['day' => nearDay($medicine->nextDay())]) : null,
                                    $medicine->ends_at ? __('Until :day', ['day' => day($medicine->lastDay($person))]) : null,
                                ])))<span class="soft">{{ $about }}</span><br>@endif
                                @if ($tablets->state !== 'unknown')<small class="{{ $tablets->state === 'ok' ? 'soft' : 'bad strong' }}">{{ App\Support\Stock::inWords($tablets) }}</small>@endif
                            </span>
                            <span class="num dose">{{ $medicine->tablets() }}</span>
                            @if ($can)<x-icon name="chevron-right" class="soft"/>@endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($ended->isNotEmpty())
            <details class="more">
                <summary>{{ __('Stopped medicines') }} <span class="soft">{{ num($ended->count()) }}</span></summary>
                <ul class="lines">
                    @foreach ($ended->sortByDesc('starts_at') as $medicine)
                        <li><x-pill :shape="$medicine->shape" :colour="$medicine->colour"/>
                            <span class="text"><b>{{ $medicine->name }}</b> <span class="num">{{ $medicine->dose() }}</span><br><small class="soft">{{ day($medicine->starts_at) }} - {{ day($medicine->stopped_at ?? $medicine->lastDay($person)) }}</small></span></li>
                    @endforeach
                </ul>
            </details>
        @endif
    </div>
</x-app>
