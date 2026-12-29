{{-- Messages on this phone, on the page with the alarms and in the settings. js/app.js: remindButton --}}
@php $on = auth()->user()->devices()->exists(); @endphp
<section {{ $attributes }} data-reminders aria-labelledby="h-reminders">
    <div>
        <h2 id="h-reminders">{{ __('Reminders on this phone') }}</h2>
        <p class="soft" data-help>{{ $on ? __('They are on. A message comes at every medicine time, also when the app is closed.') : __('A message comes at every medicine time, also when the app is closed. On an iPhone add the app to the home screen first.') }}</p>
    </div>
    @unless (auth()->user()->isKnown())
        <x-needs-account>{{ __('Reminders come to an account.') }}</x-needs-account>
    @endunless
    <div class="row wrap" @unless (auth()->user()->isKnown()) hidden @endunless>
        <button class="btn slim" type="button" data-remind hidden data-key="{{ App\Support\Push::publicKey() }}" data-ok="{{ __('Good. This phone reminds you from now on.') }}" data-no="{{ __('Notifications are off for this site. Allow them in the settings of the browser.') }}"><x-icon name="alarm-clock"/>{{ __('Remind me') }}</button>
        @if ($on)<form method="post" action="{{ route('reminders.destroy') }}">@csrf @method('delete')<button class="btn line slim">{{ __('Turn off') }}</button></form>@endif
    </div>
</section>
