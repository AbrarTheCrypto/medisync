{{-- How long something waits for the admin --}}
@props(['since'])
<span class="row small soft"><x-icon name="clock"/>{{ __('Waiting for :time', ['time' => num($since->diffForHumans(['syntax' => true, 'skip' => 'week']))]) }}</span>
