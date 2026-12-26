<x-gate :title="__('Log in')">
    @if ($invited)<p class="note"><x-icon name="hand-heart"/><span>{{ __('You have an invitation. Log in or open an account, then it opens by itself.') }}</span></p>@endif
    @if (session('blocked'))<p class="error-box" role="alert"><x-icon name="lock"/>{{ __('This account is blocked. Only the admin can open it again.') }}</p>@endif
    @if (config('services.google.id'))<x-google class="wide"/><p class="or">{{ __('or with email') }}</p>@endif
    <form class="stack" method="post" action="{{ route('login') }}">
        @csrf
        <x-field name="email" type="email" :label="__('Email')" autocomplete="email" required/>
        <x-password :label="__('Password')"/>
        <button class="btn big wide">{{ __('Log in') }}</button>
    </form>
    <p class="row apart wrap"><a class="link" href="{{ route('password.request') }}">{{ __('Forgot the password?') }}</a><a class="link" href="{{ route('register') }}">{{ __('Open an account') }}</a></p>
    @if (config('app.demo'))<x-demo-doors/>@endif
</x-gate>
