{{-- The medicines of one time of day. A tap on a line marks that one medicine. --}}
@props(['person', 'time', 'can'])
<ul class="pills">
    @foreach ($time->items as $item)
        <li>
            <form method="post" action="{{ route('dose.store', $person) }}" data-swap="dose">
                @csrf @if ($item->dose) @method('delete') @endif
                <input type="hidden" name="slot" value="{{ $time->slot }}">
                <input type="hidden" name="date" value="{{ $time->at->toDateString() }}">
                <input type="hidden" name="medicine" value="{{ $item->medicine->id }}">
                <button aria-pressed="{{ $item->dose ? 'true' : 'false' }}" @disabled(! $can)>
                    <x-pill :shape="$item->medicine->shape" :colour="$item->medicine->colour"/>
                    <span><b>{{ $item->medicine->name }}</b><br>
                        <small class="soft">{{ trans_choice('[0,1] :count tablet|[1,*] :count tablets', $item->units, ['count' => units($item->units)]) }}@if ($item->medicine->food !== 'any'), {{ __('food.'.$item->medicine->food) }}@endif @if ($item->medicine->every > 1)({{ __('every.'.$item->medicine->every) }})@endif</small></span>
                    @if ($can || $item->dose)<i class="tick-mark"><x-icon name="check"/></i>@endif
                </button>
            </form>
        </li>
    @endforeach
</ul>
