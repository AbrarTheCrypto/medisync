{{-- The settings: first what belongs to this phone, then what belongs to the account. Doctors and admins open it in their own frame. --}}
@php
    $member = $user->role === 'member';
    $pressed = fn (bool $yes) => $yes ? 'true' : 'false';
@endphp
<x-dynamic-component :component="$member ? 'app' : 'staff'" :title="__('Settings')">
    <div class="page narrow" id="page">
        <x-title :text="__('Settings')" :back="$user->homeUrl()"/>
        <div class="stack">
            {{-- The first three are kept on the phone, js/app.js presses the right buttons. --}}
            <section class="panel" aria-labelledby="h-phone">
                <h2 id="h-phone">{{ __('On this phone') }}</h2>
                <x-setting :label="__('Text size')" class="needs-js">
                    @foreach (['' => __('Normal'), 'large' => __('Large'), 'huge' => __('Very large')] as $size => $word)
                        <button type="button" data-set="size" value="{{ $size }}" aria-pressed="{{ $pressed(textSize() === $size) }}">{{ $word }}</button>
                    @endforeach
                    <x-slot:below><p class="note"><x-icon name="pill"/><span><b>Metformin 500 mg</b><br>{{ trans_choice('[0,1] :count tablet|[1,*] :count tablets', 1, ['count' => num(1)]) }}, {{ __('food.after') }}</span></p></x-slot:below>
                </x-setting>
                <x-setting :label="__('Sound')" class="needs-js">
                    @foreach (['on' => __('On'), 'off' => __('Off')] as $sound => $word)
                        <button type="button" data-set="sound" value="{{ $sound }}" aria-pressed="false">{{ $word }}</button>
                    @endforeach
                    <x-slot:below>
                        <p class="hint">{{ __('A soft click on the keys, two notes when something is saved, a warning when a number is dangerous.') }}</p>
                        <button class="btn line slim" type="button" data-hear><x-icon name="volume-2"/>{{ __('Hear the sounds') }}</button>
                    </x-slot:below>
                </x-setting>
                <x-setting :label="__('Colours')" class="needs-js">
                    @foreach (['light' => __('Light'), 'dark' => __('Dark'), '' => __('Like the phone')] as $theme => $word)
                        <button type="button" data-set="theme" value="{{ $theme }}" aria-pressed="false">{{ $word }}</button>
                    @endforeach
                </x-setting>
                <x-setting :label="__('Language')">
                    @foreach (['bn' => 'বাংলা', 'en' => 'English'] as $language => $word)
                        <form method="post" action="{{ route('language', $language) }}">@csrf<button lang="{{ $language }}" aria-pressed="{{ $pressed(app()->getLocale() === $language) }}">{{ $word }}</button></form>
                    @endforeach
                </x-setting>
            </section>

            @if ($member)
                <section class="panel" aria-labelledby="h-easy">
                    <h2 id="h-easy">{{ __('Easy screen') }}</h2>
                    <p class="soft">{{ __('The Today page with big letters and few words, for people who do not read much. Only for this account.') }}</p>
                    <div class="pick" role="group" aria-labelledby="h-easy">
                        @foreach ([1 => __('On'), 0 => __('Off')] as $easy => $word)
                            <form method="post" action="{{ route('account.update') }}" data-swap="page">@csrf @method('patch')<input type="hidden" name="easy" value="{{ $easy }}"><button aria-pressed="{{ $pressed($user->easy === (bool) $easy) }}">{{ $word }}</button></form>
                        @endforeach
                    </div>
                </section>

                <x-reminders class="panel"/>

                @unless ($user->demo_room)
                    <section class="panel" aria-labelledby="h-example">
                        <h2 id="h-example">{{ __('The example family') }}</h2>
                        <p class="soft">{{ __('An invented father, mother and son with medicines and measurements, to try everything. Your own family stays as it is.') }}</p>
                        <form method="post" action="{{ route('sample.store') }}">@csrf<button class="btn line"><x-icon name="refresh-cw"/>{{ __('Start the example again') }}</button></form>
                    </section>
                @endunless
            @endif

            <section class="panel" aria-labelledby="h-account">
                <h2 id="h-account">{{ __('My account') }}</h2>
                <form class="stack tight" method="post" action="{{ route('account.update') }}" data-swap="page">
                    @csrf @method('patch')
                    <x-field name="name" :label="__('Name')" :value="$user->name" autocomplete="name" maxlength="80" required/>
                    <button class="btn">{{ __('Save the name') }}</button>
                </form>
                @if ($user->demo_room)
                    <p class="note"><x-icon name="info"/><span>{{ __('This is a practice account. It has no password and is deleted after a day.') }}</span></p>
                @elseif ($user->isGuest())
                    <x-needs-account>{{ __('You are here without an account. What you write is deleted after a day.') }}</x-needs-account>
                    <form method="post" action="{{ route('logout') }}" data-ask="{{ __('Delete everything you have written and leave?') }}">@csrf<button class="link bad"><x-icon name="trash-2"/>{{ __('Delete and leave') }}</button></form>
                @else
                    <p class="soft">{{ __('Email') }}: {{ $user->email }}@if ($user->google_id)<br>{{ __('Connected with Google') }}@endif</p>
                    @unless ($user->isKnown())<x-needs-account>{{ __('Nobody has shown yet that this address is yours.') }}</x-needs-account>@endunless
                    @if ($user->password)<details class="more" @if ($errors->hasAny(['current_password', 'password'])) open @endif>
                        <summary>{{ __('Change the password') }}</summary>
                        <form class="stack tight" method="post" action="{{ route('account.password') }}">
                            @csrf @method('put')
                            <x-password name="current_password" :label="__('Password now')"/>
                            <x-password :label="__('New password')" autocomplete="new-password" :hint="__('8 or more, with letters and numbers')"/>
                            <button class="btn">{{ __('Change the password') }}</button>
                        </form>
                    </details>@endif
                    <details class="more" @if ($errors->hasAny(['confirm_password', 'confirm_email'])) open @endif>
                        <summary class="bad"><x-icon name="trash-2"/>{{ __('Delete my account') }}</summary>
                        <form class="stack tight" method="post" action="{{ route('account.destroy') }}">
                            @csrf @method('delete')
                            <p>{{ __('Your own profile, the profiles you made that have no owner yet, and all their records are deleted. This can not be undone.') }}</p>
                            @if ($user->google_id)<x-field name="confirm_email" type="email" :label="__('Type your email address, to be sure')" autocomplete="off" required/>
                            @else<x-password name="confirm_password" :label="__('Password, to be sure')"/>@endif
                            <button class="btn red">{{ __('Delete for ever') }}</button>
                        </form>
                    </details>
                @endif
            </section>
        </div>
    </div>
</x-dynamic-component>
