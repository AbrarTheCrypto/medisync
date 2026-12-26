{{-- A state in words, with an icon and a colour. Never only a colour. --}}
@props(['is', 'text' => null])
@php
    $icon = [
        'normal' => 'check', 'raised' => 'trending-up', 'high1' => 'trending-up', 'high2' => 'triangle-alert', 'severe' => 'octagon-alert', 'low' => 'trending-down',
        'sugar-normal' => 'check', 'sugar-high' => 'trending-up', 'sugar-very-high' => 'triangle-alert', 'sugar-danger' => 'octagon-alert', 'sugar-low' => 'trending-down', 'sugar-very-low' => 'octagon-alert',
        'done' => 'check', 'due' => 'clock', 'late' => 'circle-alert', 'missed' => 'x', 'later' => 'clock',
        'verified' => 'badge-check', 'pending' => 'clock', 'rejected' => 'undo-2', 'suspended' => 'lock',
    ][$is];
    $text ??= match (true) {
        in_array($is, App\Support\BloodPressure::GROUPS) => App\Support\BloodPressure::label($is),
        in_array($is, App\Support\BloodSugar::GROUPS) => App\Support\BloodSugar::label($is),
        default => __(['done' => 'Taken', 'due' => 'Time now', 'late' => 'Not taken yet', 'missed' => 'Missed', 'later' => 'Later',
            'verified' => 'Verified', 'pending' => 'Being checked', 'rejected' => 'Papers sent back', 'suspended' => 'Suspended'][$is]),
    };
@endphp
<span {{ $attributes->class(['tag', 'is-'.$is]) }}><x-icon :name="$icon"/>{{ $text }}</span>
