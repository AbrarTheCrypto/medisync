{{-- All readings of one day. A tap on the line opens the page about it, the bin deletes it (js/app.js: removeRow). --}}
@props(['person', 'readings', 'can'])
<h3 class="day-head">{{ nearDay($readings->first()->taken_at) }}</h3>
<ul class="lines">
    @foreach ($readings as $r)
        @php $page = $r->group() ? 'reading.show' : ($can ? 'reading.edit' : null); @endphp
        <li>
            <span class="time soft">{{ clock($r->taken_at) }}</span>
            <a class="text" @if ($page) href="{{ route($page, [$person, $r]) }}" @endif>
                <b class="num mid">{{ $r->type === 'sugar' ? num($r->value) : $r->inWords() }}</b> @if ($r->group())<x-tag :is="$r->group()"/>@endif
                <br><small class="soft">{{ implode(', ', array_filter([
                    $r->pulse ? __('Pulse :pulse', ['pulse' => num($r->pulse)]) : null,
                    $r->type === 'sugar' && $r->context ? __('meal.'.$r->context) : null,
                    $r->author?->name ?? __('someone'),
                    $r->type === 'symptom' ? null : $r->note,
                ])) }}</small>
            </a>
            @if ($can)
                <form method="post" action="{{ route('reading.destroy', [$person, $r]) }}" data-ask="{{ __('Remove this reading?') }}" data-remove>
                    @csrf @method('delete')
                    <button class="round" aria-label="{{ __('Remove') }}: {{ $r->inWords() }}, {{ clock($r->taken_at) }}"><x-icon name="trash-2"/></button>
                </form>
            @endif
        </li>
    @endforeach
</ul>
