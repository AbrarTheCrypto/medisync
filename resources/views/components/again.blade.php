{{-- "Measure again in 15 minutes". js/app.js counts down, rings at the end and asks the phone to remind (not for the example family). --}}
@props(['person', 'reading'])
@php
    $at = $reading->measureAgainAt();
    $what = $reading->type === 'bp' ? __('Blood pressure') : __('Sugar');
@endphp
<section class="again" data-again="{{ $at->timestamp }}" data-ring="{{ $what }}: {{ __('Time to measure again') }}" aria-labelledby="h-again">
    <div>
        <h2 id="h-again">{{ $what }}: {{ __('Measure again at :time', ['time' => clock($at)]) }}</h2>
        <p class="soft needs-js" data-help>{{ __('Keep this page open, then it rings.') }}</p>
    </div>
    <output class="num" data-left aria-live="off"></output>
    <div class="row wrap">
        <a class="btn line slim" href="{{ route('reading.create', [$person, 'type' => $reading->type]) }}">{{ __('Write the new number') }}</a>
        <button class="btn line slim" type="button" data-remind hidden data-key="{{ $person->is_sample || ! auth()->user()->isKnown() ? '' : App\Support\Push::publicKey() }}" data-ok="{{ __('Good. Your phone reminds you at :time.', ['time' => clock($at)]) }}" data-no="{{ __('Notifications are off for this site. Keep this page open, then it rings.') }}"><x-icon name="alarm-clock"/>{{ __('Remind me') }}</button>
    </div>
</section>
