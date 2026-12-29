@php $account = auth()->user()?->isGuest() === false ? auth()->user() : null; @endphp
<x-public :title="__('Write to us')" :description="__('A question, a mistake in the app or an idea: write to the people who made it.')">
    <div class="page narrow">
        <x-title :text="__('Write to us')"><x-slot:sub>{{ __('A question, a mistake in the app or an idea. The answer comes by mail.') }}</x-slot:sub><x-doodle name="mail"/></x-title>
        <form class="stack" method="post" action="{{ route('contact') }}">
            @csrf
            <p class="note bad"><x-icon name="phone"/><span>{{ __('Is somebody in danger right now? Do not write, call 999.') }}</span></p>
            <x-field name="message" :label="__('Your message')"><textarea id="f-message" name="message" rows="6" minlength="10" maxlength="1500" required @error('message') aria-invalid="true" aria-describedby="f-message-help" @enderror>{{ old('message') }}</textarea></x-field>
            @if ($account)<p class="soft">{{ __('The answer goes to :email.', ['email' => $account->email]) }}</p>@else<x-field name="email" type="email" :label="__('Your email address')" autocomplete="email" required/>@endif
            <label class="hide" aria-hidden="true">Website<input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            <button class="btn big">{{ __('Send') }}</button>
            <p class="small soft">{{ __('Please no names of patients and no health data in here.') }}</p>
        </form>
    </div>
</x-public>
