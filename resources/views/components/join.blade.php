{{-- For a guest: after two minutes, or when he has written two things of his own, js/app.js opens this (offerAccount). "Later" is always possible. --}}
<dialog class="menu ask join" data-join data-written="{{ App\Support\Guest::written(auth()->user()) }}" aria-labelledby="h-join">
    <div class="stack tight">
        <x-doodle name="safe"/>
        <h2 id="h-join" tabindex="-1">{{ __('Shall we keep this for you?') }}</h2>
        <p>{{ __('Without an account everything you have written is deleted after a day. With one it stays, also what you have written until now.') }}</p>
        <x-google class="wide"/>
        <a class="btn big wide {{ config('services.google.id') ? 'line' : 'sun' }}" href="{{ route('register') }}">{{ config('services.google.id') ? __('Continue with email') : __('Open an account') }}</a>
        <form class="row apart wrap" method="dialog"><a class="link" href="{{ route('login') }}">{{ __('I already have an account') }}</a><button class="link">{{ __('Later') }}</button></form>
    </div>
</dialog>
