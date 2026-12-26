{{-- The last pressure or sugar with its meaning. It leads to the page that says what to do. On the easy screen the meaning stands above it. --}}
@props(['person', 'reading', 'easy' => false])
<a class="result" href="{{ route('reading.show', [$person, $reading]) }}">
    <span class="reading">@if ($reading->type === 'bp'){{ num($reading->systolic) }}<i>/</i>{{ num($reading->diastolic) }}@else{{ num($reading->value) }} <small>mmol/L</small>@endif</span>
    <span>@unless ($easy)<x-tag :is="$reading->group()"/><br>@endunless<small class="soft">{{ nearDay($reading->taken_at) }}, {{ clock($reading->taken_at) }}</small></span>
    <span class="link">{{ __('What to do') }}<x-icon name="chevron-right"/></span>
</a>
