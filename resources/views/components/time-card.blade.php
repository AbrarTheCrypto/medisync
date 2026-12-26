{{-- One time of day on the Today page. Open when it is time, one line when it is done or later.
     It is called $time here, because $slot already means the content of a component in Blade. --}}
@props(['person', 'time', 'can', 'button' => null])
@php
    $when = ($time->at->isToday() ? '' : __('Yesterday').', ').clock($time->at);
    $id = 'slot-'.$time->slot.($time->at->isToday() ? '' : '-yesterday');
@endphp
@if (in_array($time->state, ['due', 'late']))
    <section class="now-card is-{{ $time->state }}" id="{{ $id }}">
        <header><h2>{{ __($time->slot.' medicine') }}</h2><span class="soft">{{ $when }}</span></header>
        <x-pills :person="$person" :time="$time" :can="$can"/>
        @if ($can)
            <form method="post" action="{{ route('dose.store', $person) }}" data-swap="slot">
                @csrf
                <input type="hidden" name="slot" value="{{ $time->slot }}"><input type="hidden" name="date" value="{{ $time->at->toDateString() }}">
                <button class="btn big wide sun"><x-icon name="check"/>{{ $button ?? __($time->slot.' medicine taken') }}</button>
            </form>
        @endif
        @if ($time->state === 'late' && $person->owner_id !== auth()->id())
            @php $ask = __(':name, did you take the '.$time->slot.' medicine?', ['name' => $person->shortName()]); @endphp
            <a class="link" target="_blank" rel="noopener noreferrer" href="https://wa.me/?text={{ rawurlencode($ask) }}" data-share-text="{{ $ask }}"><x-icon name="send"/>{{ __('Send a reminder') }}</a>
        @endif
    </section>
@else
    <details class="time-line is-{{ $time->state }}" id="{{ $id }}">
        <summary>
            <x-icon :name="$time->state === 'done' ? 'circle-check' : ['morning' => 'sunrise', 'noon' => 'sun', 'evening' => 'sunset', 'night' => 'moon'][$time->slot]"/>
            <b>{{ __($time->slot.' medicine') }}</b><span class="soft">{{ $when }}</span>
            <span class="end">{{ $time->state === 'done' ? __('Taken') : trans_choice('{1} :count medicine|[2,*] :count medicines', $time->total, ['count' => num($time->total)]) }}</span>
        </summary>
        <x-pills :person="$person" :time="$time" :can="$can"/>
        @if ($by = $time->items->pluck('dose')->filter()->last())
            <p class="small soft">{{ __('Marked by :name at :time', ['name' => $by->marker?->name ?? __('someone'), 'time' => clock($by->created_at)]) }}</p>
        @endif
    </details>
@endif
