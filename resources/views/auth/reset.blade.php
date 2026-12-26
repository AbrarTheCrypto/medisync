<x-gate :title="__('A new password')">
    <form class="stack" method="post" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-field name="email" type="email" :label="__('Email')" :value="$email" autocomplete="email" required/>
        <x-password :label="__('New password')" autocomplete="new-password" :hint="__('8 or more, with letters and numbers')"/>
        <button class="btn big wide">{{ __('Save the new password') }}</button>
    </form>
</x-gate>
