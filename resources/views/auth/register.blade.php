@php $doctor = old('role', $role) === 'doctor'; @endphp
<x-gate :title="$doctor ? __('An account for a doctor') : __('Open an account')">
    @if (App\Support\Guest::current() && ! $doctor)
        <p class="note"><x-icon name="heart-pulse"/><span>{{ session('why') ?? __('Everything you have written until now stays and comes into this account.') }}</span></p>
    @endif
    @if ($invited)<p class="note"><x-icon name="hand-heart"/><span>{{ __('You have an invitation. Log in or open an account, then it opens by itself.') }}</span></p>@endif
    @if ($doctor)<p class="soft">{{ __('You need your BMDC number and a photo of the certificate. The admin compares them before you can answer.') }}</p>@endif
    @if (config('services.google.id'))<x-google class="wide" :as="$doctor ? 'doctor' : null"/><p class="or">{{ __('or with email') }}</p>@endif
    <form class="stack" method="post" action="{{ route('register') }}">
        @csrf
        <input type="hidden" name="role" value="{{ $doctor ? 'doctor' : 'member' }}">
        <x-field name="name" :label="__('Name')" autocomplete="name" maxlength="80" required/>
        <x-field name="email" type="email" :label="__('Email')" autocomplete="email" required :hint="App\Support\Post::works() ? __('A code comes to this address.') : null"/>
        <x-password :label="__('Password')" autocomplete="new-password" :hint="__('8 or more, with letters and numbers')"/>
        <button class="btn big wide">{{ App\Support\Post::works() ? __('Send me the code') : __('Open the account') }}</button>
        <p class="small soft">{{ __('Your records are seen only by you and by the people you choose.') }} <a href="{{ route('rules') }}#privacy">{{ __('Privacy') }}</a></p>
    </form>
    <p class="row apart wrap">
        <a class="link" href="{{ route('login') }}">{{ __('I already have an account') }}</a>
        @if ($doctor)<a class="link" href="{{ route('register') }}">{{ __('I am here for my family') }}</a>@else<a class="link" href="{{ route('register', ['as' => 'doctor']) }}">{{ __('I am a doctor') }}</a>@endif
    </p>
</x-gate>
