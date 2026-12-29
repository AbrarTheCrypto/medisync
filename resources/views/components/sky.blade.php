{{--
  The river in front of the house under the sky of this hour. js/sky.js gives the colours and moves the sun.
  The line of the day goes from 5 in the morning (left) to midnight (right). With $slots every time that has medicine is a point on it.
--}}
@props(['slots' => [], 'tag' => 'section'])
@php
    $place = function (Carbon\CarbonInterface $time) {
        $part = max(0, min(1, ($time->hour * 60 + $time->minute - 300) / 1140));

        return round(22 + $part * 356, 1).' '.round(92 - sin($part * M_PI) * 70, 1);
    };
    $line = collect(range(0, 24))->map(fn ($i) => ($i ? 'L' : 'M').$place(today()->setTime(5, 0)->addMinutes($i * 47)))->implode('');
@endphp
<{{ $tag }} {{ $attributes->class('sky') }}>
    <svg class="arc behind" viewBox="0 0 400 122" aria-hidden="true">
        <g class="sun" transform="translate(200 22)">{{-- js/sky.js puts it where it belongs --}}<circle class="halo" r="24"/><circle class="disc" r="14"/><path class="crater" d="M-5-4a2.8 2.8 0 1 0 .1 0zM5 2a2.2 2.2 0 1 0 .1 0zM-2 6a1.6 1.6 0 1 0 .1 0z"/></g>
    </svg>
    <x-scene/>
    <svg class="arc" viewBox="0 0 400 122" aria-hidden="true">
        <path class="path" d="{{ $line }}"/>
        @foreach ($slots as $time)      {{-- $slot is the content of this component --}}
            <g class="stop is-{{ $time->state }}" transform="translate({{ $place($time->at) }})">
                <circle r="9"/>@if ($time->state === 'done')<path d="M-3.8 .3-1.1 3 4.2-2.6"/>@endif
                <text y="27">{{ num($time->at->format('g:i')) }}</text>
            </g>
        @endforeach
    </svg>
    {{ $slot }}
</{{ $tag }}>
