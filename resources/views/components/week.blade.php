{{-- One ring for each of the last seven days --}}
@props(['week'])
<ol class="week">
    @foreach ($week as $day)
        <li><x-ring :day="$day"/><b>{{ $day->day->isToday() ? __('Today') : shortDay($day->day) }}</b><small class="soft">{{ num($day->taken.'/'.$day->total) }}</small></li>
    @endforeach
</ol>
