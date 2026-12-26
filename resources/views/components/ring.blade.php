{{--
  The day as a ring, the same one as in the logo. Clockwise from the top: morning, noon, evening, night.
  done = taken, wait = still to come, missed = not taken, none = nothing to take.
  The heart in the middle has its colour when the blood pressure was measured. With "count" the taken doses stand there.
--}}
@props(['day' => null, 'parts' => null, 'bp' => false, 'count' => false])
@php
    $look = ['done' => 'done', 'due' => 'wait', 'later' => 'wait', 'late' => 'missed', 'missed' => 'missed'];
    $parts ??= collect(App\Models\Person::SLOTS)->map(fn ($slot) => $look[$day->slots->get($slot)?->state] ?? 'none')->all();
@endphp
<svg {{ $attributes->class('ring') }} viewBox="0 0 100 100"
     @if ($count) role="img" aria-label="{{ __(':taken of :total medicines', ['taken' => num($day->taken), 'total' => num($day->total)]) }}" @else aria-hidden="true" @endif>
    @foreach ($parts as $i => $part)
        <path class="part {{ $part }}" data-part="{{ $i }}" transform="rotate({{ $i * 90 }} 50 50)" d="M59.2 10.1A41 41 0 0 1 89.9 40.8"/>
    @endforeach
    @if ($count && $day->total)
        <text x="50" y="59" text-anchor="middle">{{ num($day->taken.'/'.$day->total) }}</text>
    @else
    <g class="heart {{ $bp || $day?->bp ? 'on' : '' }}">
        <path d="M50 73.5C43.2 68 25.8 56.2 25.8 43.2C25.8 34.5 32 28.9 38.8 28.9C43.8 28.9 47.8 31.7 50 35.7C52.2 31.7 56.2 28.9 61.2 28.9C68 28.9 74.2 34.5 74.2 43.2C74.2 56.2 56.8 68 50 73.5Z"/>
        <path class="half" d="M38.9 64.5C32.3 58.6 25.8 51.1 25.8 43.2C25.8 34.5 32 28.9 38.8 28.9C43.8 28.9 47.8 31.7 50 35.7C52.2 31.7 56.2 28.9 61.2 28.9C63.3 28.9 65.5 29.5 67.3 30.5Z"/>
    </g>
    @endif
</svg>
