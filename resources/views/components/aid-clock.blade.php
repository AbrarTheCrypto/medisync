@props(['topic'])
{{-- The beat for pressing the chest and the timer for burns and bites. Both work without internet too. --}}
@isset($topic->beat)<button class="btn sun" type="button" data-beat="{{ $topic->beat }}" data-stop="{{ __('Stop the beat') }}"><x-icon name="heart-pulse"/><span>{{ __('Press with the beat') }}</span></button>@endisset
@isset($topic->timer)<button class="btn line" type="button" data-timer="{{ $topic->timer * 60 }}" data-end="{{ __('The time is up') }}"><x-icon name="clock"/><span>{{ __('Start :n minutes', ['n' => num($topic->timer)]) }}</span></button>@endisset
