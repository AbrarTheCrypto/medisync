@php
    $jokes = [__('No VC money, just prayers from Ammu'), __('Funded by tea and late nights'), __('Homemade in Dhaka')];

    // What happens at home during the day: from minute, to minute, the ring, title, time, text. js/app.js shows the one that fits the place of the sun.
    $day = [
        [300, 434, ['wait', 'wait', 'none', 'wait'], __('The day begins'), null, __('Before tea and before the first tablet is a good time to measure the pressure.')],
        [435, 779, ['done', 'wait', 'none', 'wait'], __('morning medicine'), '8:00', __('One alarm with a name, not five. One tap, and the first part of the ring is full.')],
        [780, 1034, ['done', 'done', 'none', 'wait'], __('noon medicine'), '14:00', __('Ammu forgot? You see it from the office and can remind her.')],
        [1035, 1259, ['done', 'done', 'none', 'wait'], __('Pressure 135/82'), '18:00', __('She writes the number. The app says right away if it is normal or high.')],
        [1260, 1440, ['done', 'done', 'none', 'done'], __('night medicine'), '22:00', __('The ring is full. Everything of today is taken.')],
    ];
@endphp
<x-public :description="__('Medicines, blood pressure and sugar of your parents in one place. Write a number and the app says at once what to do.')" sky>
    <x-sky class="hero" data-hero>
        <div class="hero-words">
            <h1>{{ __('Did Ammu take her medicine? Know without calling.') }}</h1>
            <p>{{ __('Medicines, blood pressure and sugar of your parents in one place. Write a number and the app says at once what to do.') }}</p>
            <div class="row wrap">
                @auth
                    <a class="btn big sun" href="{{ auth()->user()->homeUrl() }}">{{ __('Open the app') }}</a>
                @else
                    <x-google/>
                    <a class="btn big sun" href="{{ route('register') }}">{{ config('services.google.id') ? __('Continue with email') : __('Open an account') }}</a>
                @endauth
            </div>
            <a class="link" href="{{ route('first-aid') }}"><x-icon name="cross"/>{{ __('An emergency? See first aid') }}</a>
            <button class="joke" type="button" data-joke="{{ json_encode($jokes, JSON_UNESCAPED_UNICODE) }}"><x-icon name="heart-pulse"/><span>{{ $jokes[0] }}</span></button>
        </div>

        <input class="pull needs-js" type="range" min="300" max="1439" value="{{ max(300, now()->hour * 60 + now()->minute) }}" data-hour aria-label="{{ __('Time of day. Move it to see what happens at home.') }}">
        <p class="pull-hint needs-js" aria-hidden="true">{{ __('Pull the sun, let the day pass') }}</p>
        <div class="moment" aria-live="polite">
            @foreach ($day as [$from, $to, $ring, $title, $time, $text])
                <div data-from="{{ $from }}" data-to="{{ $to }}" class="{{ $from === 435 ? 'now' : '' }}">
                    <x-ring :parts="$ring" bp/>
                    <div><h2>{{ num($title) }} @if ($time)<span class="soft">{{ clock($time) }}</span>@endif</h2><p>{{ $text }}</p></div>
                </div>
            @endforeach
        </div>
    </x-sky>

    <div class="page home">
        <section class="try-bp" aria-labelledby="h-try" data-check="{{ route('check') }}">
            <div>
                <h2 id="h-try">{{ __('What does your pressure mean?') }}</h2>
                <p class="soft">{{ __('Move the two sliders to the numbers on your meter. Nothing is saved.') }}</p>
                <p class="reading gap"><span data-sys-out>{{ num(138) }}</span><i>/</i><span data-dia-out>{{ num(86) }}</span></p>
                <label class="slider"><span>{{ __('Upper') }}</span><input type="range" min="80" max="210" value="138" data-sys></label>
                <label class="slider"><span>{{ __('Lower') }}</span><input type="range" min="45" max="135" value="86" data-dia></label>
            </div>
            <div aria-live="polite">
                <p data-verdict><x-tag is="high1"/></p>
                <ol class="steps" data-steps>@foreach (App\Support\FirstAid::steps('high1')->now as $step)<li>{{ $step }}</li>@endforeach</ol>
            </div>
            <div hidden>@foreach (App\Support\BloodPressure::GROUPS as $group)<x-tag :is="$group" :data-group="$group"/>@endforeach</div>
        </section>

        <section class="group is-now" aria-labelledby="h-aid">
            <h2 id="h-aid">{{ __('First aid, open to everyone') }}</h2>
            <p class="soft">{{ __('What to do until the doctor or the ambulance comes.') }}</p>
            <x-topics :topics="$topics"/>
            <a class="link" href="{{ route('first-aid') }}">{{ __('All topics') }}<x-icon name="chevron-right"/></a>
        </section>
    </div>
</x-public>
