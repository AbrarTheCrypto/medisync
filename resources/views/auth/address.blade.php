<x-gate :title="__('Is this your address?')">
    @if (session('why'))<p class="note"><x-icon name="lock"/><span>{{ session('why') }}</span></p>@endif
    <p>{{ __('This account was opened without a code. We send one to the address now, so nobody can use the address of somebody else.') }}</p>
    <form class="stack" method="post" action="{{ route('address') }}">
        @csrf
        <x-field name="email" type="email" :label="__('Email')" :value="$email" autocomplete="email" required/>
        <button class="btn big wide">{{ __('Send me the code') }}</button>
    </form>
    <p><a class="link" href="{{ route('account') }}">{{ __('Later') }}</a></p>
</x-gate>
