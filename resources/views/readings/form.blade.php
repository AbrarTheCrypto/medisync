{{-- One form for a new reading and for correcting an old one --}}
@php $new = ! $reading->exists; $type = $new ? old('type', $reading->type) : $reading->type; @endphp
<x-app :person="$person" :title="$new ? __('Write a reading') : __('Correct a reading')" focus>
    <div class="page narrow" id="page">
        @if ($new)
            <x-title :text="__('Write a reading')" :back="route('today', $person)" :label="$person->name"/>
        @else
            <x-title :text="__('Correct a reading')" :back="route('records', [$person, 'type' => $type])" :label="__('Correct a reading')"/>
        @endif

        @if ($new)<nav class="pick spread" data-glide="write" aria-label="{{ __('What to write') }}">
            @foreach (['bp' => __('Pressure'), 'sugar' => __('Sugar'), 'weight' => __('Weight'), 'symptom' => __('Symptoms')] as $key => $name)
                <a href="{{ route('reading.create', [$person, 'type' => $key]) }}" @if ($key === $type) aria-current="page" @endif>{{ $name }}</a>
            @endforeach
        </nav>@endif

        <form class="stack" method="post" action="{{ $new ? route('reading.store', $person) : route('reading.update', [$person, $reading]) }}" data-swap="page" @if ($type === 'bp') data-keypad @endif>
            @csrf @unless ($new) @method('put') @endunless
            <input type="hidden" name="type" value="{{ $type }}">

            @if ($type === 'bp')
                <div class="bp-entry">
                    @foreach (['systolic' => __('Upper'), 'diastolic' => __('Lower'), 'pulse' => __('Pulse')] as $name => $label)
                        <div>
                            <label for="f-{{ $name }}">{{ $label }}</label>
                            <input class="num" id="f-{{ $name }}" name="{{ $name }}" type="text" inputmode="numeric" pattern="[0-9০-৯]{2,3}" maxlength="3" autocomplete="off"
                                value="{{ num(old($name, $reading->{$name})) }}" @if ($name !== 'pulse') required @endif @error($name) aria-invalid="true" aria-describedby="bp-error" @enderror>
                        </div>
                    @endforeach
                </div>
                @if ($errors->hasAny(['systolic', 'diastolic', 'pulse']))
                    <p class="error-box" role="alert" id="bp-error"><x-icon name="circle-alert"/>{{ num($errors->first('systolic') ?: $errors->first('diastolic') ?: $errors->first('pulse')) }}</p>
                @endif
                <p class="live-tag" data-live-tag aria-live="polite"></p>
                <div class="keypad" data-keys hidden>
                    @foreach ([1, 2, 3, 4, 5, 6, 7, 8, 9] as $n)<button type="button" data-key="{{ $n }}">{{ num($n) }}</button>@endforeach
                    <button type="button" data-key="back" aria-label="{{ __('Remove the last digit') }}"><x-icon name="arrow-left"/></button>
                    <button type="button" data-key="0">{{ num(0) }}</button>
                    <button type="button" data-key="next" data-next="{{ __('Next') }}" data-save="{{ __('Save') }}">{{ __('Next') }}</button>
                </div>
            @elseif ($type === 'sugar')
                <x-field name="value" :label="__('Sugar (mmol/L)')" :value="$reading->value" inputmode="decimal" autocomplete="off" required autofocus :hint="__('The number on the meter, like 6.4')"/>
                <fieldset>
                    <legend>{{ __('When was it measured?') }}</legend>
                    <div class="choice">
                        @foreach (['fasting', 'after', 'random'] as $meal)
                            <label><input type="radio" name="context" value="{{ $meal }}" @checked(old('context', $reading->context ?? 'fasting') === $meal)>{{ __('meal.'.$meal) }}</label>
                        @endforeach
                    </div>
                </fieldset>
            @elseif ($type === 'weight')
                <x-field name="value" :label="__('Weight (kg)')" :value="$reading->value" inputmode="decimal" autocomplete="off" required autofocus/>
            @else
                <div class="field" data-chips>
                    <span class="label">{{ __('What is wrong?') }}</span>
                    <div class="choice">
                        @foreach (App\Http\Controllers\ReadingController::SYMPTOMS as $sign)<label><input type="checkbox" value="{{ __($sign) }}">{{ __($sign) }}</label>@endforeach
                    </div>
                </div>
                <div class="field">
                    <span class="label bad">{{ __('These need help right away') }}</span>
                    <div class="choice">
                        @foreach (['heart-attack' => __('Chest pain'), 'stroke' => __('Weak arm or leg, trouble speaking'), 'asthma' => __('Trouble breathing')] as $topic => $sign)
                            <a class="btn line red slim" href="{{ route('first-aid.show', $topic) }}">{{ $sign }}</a>
                        @endforeach
                    </div>
                </div>
                <x-field name="note" :label="__('In your own words')" :hint="__('Tap the words above or write it here')"><textarea id="f-note" name="note" maxlength="255" required aria-describedby="f-note-help" @error('note') aria-invalid="true" @enderror>{{ old('note', $reading->note) }}</textarea></x-field>
            @endif

            <button class="btn big wide"><x-icon name="check"/>{{ __('Save') }}</button>

            <details class="more" @if ($errors->has('taken_at')) open @endif>
                <summary><x-icon name="clock"/>{{ $new ? __('Time: now') : nearDay($reading->taken_at).', '.clock($reading->taken_at) }}@if ($type !== 'symptom') <span class="soft small">{{ __('and a note') }}</span>@endif</summary>
                <div class="stack tight">
                    <x-field name="taken_at" type="datetime-local" :label="__('Another time')" :value="$new ? null : $reading->taken_at->format('Y-m-d\TH:i')" :max="now()->format('Y-m-d\TH:i')" :hint="__('Leave it empty for right now')"/>
                    @if ($type === 'bp')
                        <fieldset>
                            <legend>{{ __('Which arm?') }}</legend>
                            <div class="choice">
                                @foreach (['left' => __('Left'), 'right' => __('Right')] as $arm => $label)<label><input type="radio" name="context" value="{{ $arm }}" @checked(old('context', $reading->context ?? 'left') === $arm)>{{ $label }}</label>@endforeach
                            </div>
                        </fieldset>
                    @endif
                    @if ($type !== 'symptom')<x-field name="note" :label="__('Note')" :value="$reading->note" maxlength="255" optional/>@endif
                </div>
            </details>
        </form>

        @if ($type === 'bp' && $new)
            <section class="calm" aria-labelledby="h-calm">
                <h2 id="h-calm">{{ __('Before you measure') }}</h2>
                <ul class="dots">
                    <li>{{ __('Sit quietly for five minutes, back against the chair, both feet on the floor.') }}</li>
                    <li>{{ __('Rest the arm on a table at the height of the heart.') }}</li>
                    <li>{{ __('No tea, coffee, smoking or walking in the last 30 minutes. Empty the bladder.') }}</li>
                    <li>{{ __('Do not talk. Measure twice, one minute apart, and write both.') }}</li>
                </ul>
                <button class="btn line" type="button" data-breathe="300" data-in="{{ __('Breathe in') }}" data-out="{{ __('Breathe out') }}" data-end="{{ __('Now measure') }}"><x-icon name="wind"/>{{ __('Five quiet minutes together') }}</button>
            </section>
        @endif
    </div>
</x-app>
