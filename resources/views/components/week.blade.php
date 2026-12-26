{{-- The last seven days. A tick: everything was taken. A number: so many of so many. --}}
@props(['week'])
<ol class="week">
    @foreach ($week as $day)
        @php
            $today = $day->day->isToday();
            $state = match (true) { $day->total === 0 => 'none', $day->taken === $day->total => 'full', $today => 'open', default => 'part' };
        @endphp
        <li class="is-{{ $state }}">
            <span>@if ($state === 'full')<x-icon name="check"/><b class="hide">{{ __('Everything taken') }}</b>@elseif ($state === 'none')<x-icon name="minus"/><b class="hide">{{ __('No medicines') }}</b>@else{{ num($day->taken.'/'.$day->total) }}@endif</span>
            {{ $today ? __('Today') : shortDay($day->day) }}
        </li>
    @endforeach
</ol>
