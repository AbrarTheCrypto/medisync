@php
    use App\Support\Stock;

    $can = auth()->user()->can('manage', $person);
    $count = fn ($n) => trans_choice('[0,1] :count tablet|[1,*] :count tablets', $n, ['count' => units($n)]);

    // The list as a message, for whoever goes to the pharmacy
    $message = $lists->map(fn ($list) => implode("\n", [
        __('To buy for :name', ['name' => $list->person->shortName()]).':',
        ...$list->rows->map(fn ($one) => $one->medicine->name.($one->buy ? ', '.$count($one->buy) : '')),
    ]))->implode("\n\n");
@endphp
<x-app :person="$person" :title="__('Stock')" nav="medicines">
    <div class="page" id="page">
        <x-title :text="__('Medicines')"/>
        <x-medicine-nav :person="$person" now="stock"/>

        @if ($stock->isEmpty())
            <div class="empty">
                <x-icon name="package-plus"/>
                <h2>{{ __('No medicines yet') }}</h2>
                <p>{{ __('Add the medicines first. Then this page says until when the tablets last and what to buy.') }}</p>
                @if ($can)<a class="btn" href="{{ route('prescription', $person) }}">{{ __('Photo of a prescription') }}</a>@endif
            </div>
        @else
            <div class="cols">
                <section class="stack" aria-labelledby="h-buy">
                    <h2 id="h-buy">{{ __('To buy') }}</h2>
                    @forelse ($lists as $list)
                        @if ($lists->count() > 1)<h3 class="row"><x-face :person="$list->person" class="small"/>{{ $list->person->name }}</h3>@endif
                        <ul class="shop">
                            @foreach ($list->rows as $one)
                                <li id="buy-{{ $one->medicine->id }}">
                                    <x-pill :shape="$one->medicine->shape" :colour="$one->medicine->colour"/>
                                    <p><b>{{ $one->medicine->name }}</b><br><span class="{{ in_array($one->state, ['out', 'expired']) ? 'bad strong' : 'soft' }}">{{ Stock::inWords($one) }}</span></p>
                                    @if (auth()->user()->can('manage', $list->person))
                                        <form method="post" action="{{ route('stock.bought', [$list->person, $one->medicine]) }}" data-swap="stock">
                                            @csrf
                                            <label><span class="hide">{{ __('How many tablets?') }}</span><input name="add" value="{{ num(max(1, $one->buy)) }}" inputmode="decimal" required></label>
                                            <button class="btn sun">{{ __('Bought') }}</button>
                                        </form>
                                    @else
                                        <span class="num strong">{{ $count($one->buy) }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @empty
                        <p class="note"><x-icon name="circle-check"/><span>{{ __('Nothing to buy now. All medicines last for more than a week.') }}</span></p>
                    @endforelse
                    @if ($lists->isNotEmpty())
                        <p class="soft small">{{ __('The number is enough for the next :n days. Change it to what you really bought.', ['n' => num(Stock::DAYS)]) }}</p>
                        <div class="row wrap">
                            <a class="btn line" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode($message) }}" data-share-text="{{ $message }}"><x-icon name="send"/>{{ __('Send the list') }}</a>
                            <a class="btn line" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query=pharmacy"><x-icon name="map-pin"/>{{ __('Pharmacies near me') }}</a>
                        </div>
                    @endif
                </section>

                <section class="stack" aria-labelledby="h-home">
                    <h2 id="h-home">{{ __('At home') }}</h2>
                    <div class="shelf">
                        @foreach ($stock as $one)
                            <details class="is-{{ $one->state }}" id="stock-{{ $one->medicine->id }}">
                                <summary>
                                    <x-pill :shape="$one->medicine->shape" :colour="$one->medicine->colour"/>
                                    <span class="grow"><b>{{ $one->medicine->name }}</b><br><small class="soft">{{ Stock::inWords($one) }}</small></span>
                                    <span class="num left">{{ $one->medicine->stock === null ? '?' : units($one->medicine->stock) }}</span>
                                    <progress max="{{ Stock::DAYS }}" value="{{ $one->medicine->stock === null ? 0 : $one->days ?? Stock::DAYS }}">{{ $one->days }}</progress>
                                </summary>
                                @if ($one->oldSoon)<p class="note warn"><x-icon name="triangle-alert"/><span>{{ __('The date on the strip ends on :day. Take these first.', ['day' => day($one->medicine->expires_on)]) }}</span></p>@endif
                                @if ($can)
                                    <form method="post" action="{{ route('stock.bought', [$person, $one->medicine]) }}" data-swap="stock">
                                        @csrf
                                        <span class="label">{{ __('New tablets bought?') }}</span>
                                        <div class="choice">@foreach ([10, 14, 28, 30] as $n)<button class="btn line slim" name="add" value="{{ $n }}">+{{ num($n) }}</button>@endforeach</div>
                                    </form>
                                    <form class="counted" method="post" action="{{ route('stock.counted', [$person, $one->medicine]) }}" data-swap="stock">
                                        @csrf @method('put')
                                        <label><span class="label">{{ __('Count again') }}</span><input name="stock" value="{{ $one->medicine->stock === null ? '' : num($one->medicine->stock) }}" inputmode="decimal" required></label>
                                        <label><span class="label">{{ __('Date on the strip (EXP)') }}</span><input type="month" name="expires_on" value="{{ $one->medicine->expires_on?->format('Y-m') }}" placeholder="2027-08"></label>
                                        <button class="btn slim">{{ __('Save') }}</button>
                                    </form>
                                @endif
                            </details>
                        @endforeach
                    </div>

                    @if ($entries->isNotEmpty())
                        <h3>{{ __('Last changes') }}</h3>
                        <ul class="lines">
                            @foreach ($entries as $entry)
                                <li><x-icon :name="$entry->kind === 'bought' ? 'package-plus' : 'pencil'" class="soft"/>
                                    <span class="text"><b>{{ $entry->medicine->name }}</b>: {{ $entry->kind === 'bought' ? '+'.units($entry->after - $entry->before) : units($entry->before).' > '.units($entry->after) }}<br>
                                        <small class="soft">{{ $entry->user?->name ?? __('Somebody') }}, {{ nearDay($entry->created_at) }} {{ clock($entry->created_at) }}</small></span></li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        @endif
    </div>
</x-app>
