@php $jokes = [__('No VC money, just prayers from Ammu'), __('Funded by tea and late nights'), __('Homemade in Dhaka')]; @endphp
<x-public :description="__('Medicines, blood pressure and sugar of your parents in one place. Write a number and the app says at once what to do.')">
    <section class="hero">
        <div class="hero-words">
            <h1>{{ __('Did Ammu take her medicine? Know without calling.') }}</h1>
            <p>{{ __('Medicines, blood pressure and sugar of your parents in one place. Write a number and the app says at once what to do.') }}</p>
            <div class="row wrap">
                @auth
                    <a class="btn big sun" href="{{ auth()->user()->homeUrl() }}">{{ __('Open the app') }}</a>
                @else
                    <form method="post" action="{{ route('demo', 'caregiver') }}">@csrf<button class="btn big sun">{{ __('Try the demo') }}</button></form>
                    <a class="btn big line" href="{{ route('register') }}">{{ __('Open an account') }}</a>
                @endauth
            </div>
            <a class="link" href="{{ route('first-aid') }}"><x-icon name="cross"/>{{ __('An emergency? See first aid') }}</a>
            <button class="joke" type="button" data-joke="{{ json_encode($jokes, JSON_UNESCAPED_UNICODE) }}"><x-icon name="heart-pulse"/><span>{{ $jokes[0] }}</span></button>
        </div>

        {{-- The Today page in small. The same classes as the real one, with invented numbers. --}}
        <div class="mock" aria-hidden="true">
            <x-ring :parts="['done', 'done', 'done', 'done']" bp/>
            <div class="phone">
            <div class="hello"><div><p class="soft">{{ __('Karim Rahman') }}</p><h2>{{ __('Time for the noon medicine') }}</h2></div><x-ring :parts="['done', 'wait', 'none', 'wait']" bp/></div>
            <div class="now-card is-due">
                <ul class="pills"><li><x-pill shape="round" colour="pink"/><span><b>Calcium 500 mg</b><br><small class="soft">{{ trans_choice('[0,1] :count tablet|[1,*] :count tablets', 1, ['count' => num(1)]) }}, {{ __('food.after') }}</small></span><i class="tick-mark"></i></li></ul>
                <span class="btn wide sun"><x-icon name="check"/>{{ __('noon medicine taken') }}</span>
            </div>
            <div class="result"><span class="reading">{{ num(152) }}<i>/</i>{{ num(96) }}</span><span><x-tag is="high2"/></span></div>
            <ol class="steps">@foreach (array_slice(App\Support\FirstAid::steps('high2')->now, 0, 2) as $step)<li>{{ $step }}</li>@endforeach</ol>
            </div>
        </div>
    </section>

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

        <section class="eyes" aria-labelledby="h-eyes">
            <h2 id="h-eyes">{{ __('Look at one family through four pairs of eyes') }}</h2>
            <p class="soft">{{ __('Every button opens the same private practice room with invented people. What one does, the others see.') }}</p>
            <ul>
                @foreach ([
                    ['caregiver', 'male', 1999, 1, __('Arif, the son'), __('Mark a medicine of his father and write a reading.')],
                    ['parent', 'male', 1966, 3, __('Karim, the father'), __('Decide who may see his profile and take a permission back.')],
                    ['doctor', 'female', 1984, 2, __('Farhana, the doctor'), __('Read the report of Rokeya Begum and answer her question.')],
                    ['admin', 'male', 1990, 4, __('The admin'), __('Check the certificate of a new doctor and a complaint about another.')],
                ] as [$role, $sex, $year, $id, $name, $try])
                    <li>
                        <x-face :person="(new App\Models\Person)->forceFill(['id' => $id, 'sex' => $sex, 'birth_year' => $year, 'relation' => null])" :job="in_array($role, ['doctor', 'admin']) ? $role : null" class="big"/>
                        <h3>{{ $name }}</h3>
                        <p class="soft">{{ $try }}</p>
                        <form method="post" action="{{ route('demo', $role) }}">@csrf<button class="btn line slim">{{ __('See it as :who', ['who' => __('who.'.$role)]) }}</button></form>
                    </li>
                @endforeach
            </ul>
        </section>

        <section class="group is-now" aria-labelledby="h-aid">
            <h2 id="h-aid">{{ __('First aid, open to everyone') }}</h2>
            <p class="soft">{{ __('What to do until the doctor or the ambulance comes.') }}</p>
            <x-topics :topics="$topics"/>
            <a class="link" href="{{ route('first-aid') }}">{{ __('All topics') }}<x-icon name="chevron-right"/></a>
        </section>
    </div>
</x-public>
