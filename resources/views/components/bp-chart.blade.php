{{-- One line for each reading, from the lower to the upper number. js/app.js draws it at the size of the screen. --}}
@props(['person', 'readings', 'days', 'small' => false])
@php $points = App\Support\Chart::pressure($person, $readings, $days); @endphp
@if (count($points) > 1)
    <figure class="chart" data-chart="range" data-height="{{ $small ? 150 : 250 }}" @if ($small) data-quiet @endif data-goal="{{ $person->target_systolic }},{{ $person->target_diastolic }}"
        data-goal-text="{{ num($person->target_systolic) }},{{ num($person->target_diastolic) }}" data-points="{{ json_encode($points, JSON_UNESCAPED_UNICODE) }}">
        <figcaption class="readout" aria-live="polite"></figcaption>
        <svg role="img" aria-label="{{ $small ? __('Blood pressure').', '.__(':n days', ['n' => num($days)]) : __('Blood pressure over :days days. The table below has the same numbers.', ['days' => num($days)]) }}"></svg>
    </figure>
    @unless ($small)
        <p class="legend"><span><i></i>{{ __('Below the target') }}</span><span><i class="mid"></i>{{ __('Above the target') }}</span><span><i class="high"></i>{{ __('High') }}</span><span><i class="low"></i>{{ __('Low') }}</span><span><i class="goal"></i>{{ __('Target') }}</span></p>
    @endunless
@endif
