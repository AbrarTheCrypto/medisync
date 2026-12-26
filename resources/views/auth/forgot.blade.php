<x-gate :title="__('Forgot the password?')">
    @if ($sendsMail)
        <p class="soft">{{ __('Write your email. A link for a new password comes to it.') }}</p>
        <form class="stack" method="post" action="{{ route('password.email') }}">
            @csrf
            <x-field name="email" type="email" :label="__('Email')" autocomplete="email" required autofocus/>
            <button class="btn big wide">{{ __('Send the link') }}</button>
        </form>
    @else
        <p class="note"><x-icon name="info"/><span>{{ __('This site does not send emails yet. Open a new account with another email address. The owner of a profile can give you the permission again.') }}</span></p>
    @endif
    <p><a class="link" href="{{ route('login') }}">{{ __('Back to log in') }}</a></p>
</x-gate>
