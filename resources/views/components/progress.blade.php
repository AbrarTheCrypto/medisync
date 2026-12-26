{{-- Sent, seen, answered: where is the question now? --}}
@props(['checkup'])
@php $at = ['sent' => $checkup->created_at, 'seen' => $checkup->seen_at, 'answered' => $checkup->answered_at]; @endphp
<ol class="track" aria-label="{{ __('Where is it now?') }}">
    @foreach (['sent' => __('Sent'), 'seen' => __('Seen'), 'answered' => __('Answered')] as $step => $label)
        <li class="{{ $at[$step] ? 'on' : '' }}" @if ($at[$step]) title="{{ nearDay($at[$step]) }}, {{ clock($at[$step]) }}" @endif>{{ $label }}@unless ($at[$step])<span class="hide">, {{ __('not yet') }}</span>@endunless</li>
    @endforeach
</ol>
