<x-gate :title="__('Log in')">
    @if (session('why'))<p class="note"><x-icon name="lock"/><span>{{ session('why') }}</span></p>@endif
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
    @if (App\Support\Guest::current())
        <p class="soft">{{ __('The profiles you have made come along. What you have written about the invented family stays only with a new account.') }}</p>
    @else
        <p class="or">{{ __('or') }}</p>
        <x-try-first class="line wide"/>
    @endif
    @if (config('app.demo'))<x-demo-doors/>@endif
</x-gate>
