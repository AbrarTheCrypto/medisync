<x-gate :title="__('Open an account')">
    @if ($invited)<p class="note"><x-icon name="hand-heart"/><span>{{ __('You have an invitation. Log in or open an account, then it opens by itself.') }}</span></p>@endif
    <form class="stack" method="post" action="{{ route('register') }}">
        @csrf
        <fieldset>
            <legend>{{ __('I am here as') }}</legend>
            <div class="choice cards">
                <label><input type="radio" name="role" value="member" @checked(old('role', 'member') === 'member')><span>{{ __('Family') }}<small>{{ __('For my own health or for my parents') }}</small></span></label>
                <label><input type="radio" name="role" value="doctor" @checked(old('role') === 'doctor')><span>{{ __('Doctor') }}<small>{{ __('I have a BMDC number and will send my certificate') }}</small></span></label>
            </div>
        </fieldset>
        <x-field name="name" :label="__('Name')" autocomplete="name" maxlength="80" required/>
        <x-field name="email" type="email" :label="__('Email')" autocomplete="email" required/>
        <x-password :label="__('Password')" autocomplete="new-password" :hint="__('8 or more, with letters and numbers')"/>
        <button class="btn big wide">{{ __('Open the account') }}</button>
        <p class="small soft">{{ __('Your records are seen only by you and by the people you choose.') }} <a href="{{ route('rules') }}#privacy">{{ __('Privacy') }}</a></p>
    </form>
    <p><a class="link" href="{{ route('login') }}">{{ __('I already have an account') }}</a></p>
</x-gate>
