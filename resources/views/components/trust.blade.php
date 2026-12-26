{{-- The open score of a doctor, or "new" --}}
@props(['score'])
<span class="trust {{ $score === null ? 'new' : ($score >= 70 ? 'high' : '') }}">
    <b class="num">{{ $score === null ? __('New') : num($score) }}</b>
    @if ($score !== null)<small>{{ __('of 100') }}</small>@endif
</span>
