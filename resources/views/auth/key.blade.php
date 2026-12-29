<x-gate :title="__('The code from your phone')">
    <p>{{ __('Open the app for codes on your phone and type the six digits for :app.', ['app' => config('app.name')]) }}</p>
    <form class="stack" method="post" action="{{ route('key') }}">
        @csrf
        <x-field name="code" :label="__('The code')" class="code" inputmode="numeric" autocomplete="one-time-code" maxlength="8" data-code required autofocus/>
        <button class="btn big wide">{{ __('Log in') }}</button>
    </form>
    <p class="soft">{{ __('The phone is lost? Whoever has the server can disconnect it there.') }} <code>php artisan admin:key</code></p>
</x-gate>
