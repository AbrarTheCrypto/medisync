{{-- The first time an admin logs in on the live site --}}
<x-staff :title="__('Connect your phone')">
    <div class="page narrow" id="page">
        <x-title :text="__('Connect your phone')"><x-slot:sub>{{ __('An admin can do a lot, so a password alone is not enough. From now on you also type a code from your phone.') }}</x-slot:sub></x-title>
        <section class="panel link-card">
            <div data-qr="{{ $link }}" class="qr" role="img" aria-label="{{ __('Code to scan') }}"></div>
            <form class="stack tight" method="post" action="{{ route('key.new') }}">
                @csrf
                <ol class="steps">
                    <li>{{ __('Install Google Authenticator or a similar app on your phone.') }}</li>
                    <li>{{ __('Scan this picture with it. Or type these letters:') }} <code>{{ implode(' ', str_split($secret, 4)) }}</code></li>
                    <li>{{ __('Type the six digits that the phone shows now.') }}</li>
                </ol>
                <x-field name="code" :label="__('The code')" class="code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" data-code required/>
                <button class="btn">{{ __('Connect') }}</button>
            </form>
        </section>
    </div>
</x-staff>
