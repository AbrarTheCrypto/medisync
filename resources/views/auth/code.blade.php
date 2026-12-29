{{-- $to: "register" for a new account, "address" for an account that was opened without a code --}}
<x-gate :title="__('Look into your mail')">
    <p>{{ __('We have sent a code with six digits to :email. It is already in the subject of the mail.', ['email' => $email]) }}</p>
    <form class="stack" method="post" action="{{ route($to.'.code') }}">
        @csrf
        <x-field name="code" :label="__('The code')" class="code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" data-code required autofocus/>
        <button class="btn big wide">{{ $to === 'register' ? __('Open the account') : __('Confirm') }}</button>
    </form>
    <p class="soft">{{ __('Nothing there? Wait a minute and look into the spam folder too.') }}</p>
    <div class="row apart wrap">
        <form method="post" action="{{ route($to.'.again') }}">@csrf<button class="link">{{ __('Send a new code') }}</button></form>
        <a class="link" href="{{ route($to) }}">{{ __('Another email address') }}</a>
    </div>
</x-gate>
