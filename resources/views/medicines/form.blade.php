@php $new = ! $medicine->exists; @endphp
<x-app :person="$person" :title="$new ? __('Add a medicine') : $medicine->name" nav="medicines">
    <div class="page narrow" id="page">
        <x-title :text="$new ? __('Add a medicine') : $medicine->name" :back="route('medicines', $person)" :label="__('Medicines')"/>

        <form class="stack" method="post" action="{{ $new ? route('medicine.store', $person) : route('medicine.update', [$person, $medicine]) }}" data-dose-form data-read="{{ route('dose.read') }}">
            @csrf @unless ($new) @method('put') @endunless

            <x-field name="name" :label="__('Name on the packet')" :value="$medicine->name" maxlength="80" list="names" autocomplete="off" required :autofocus="$new"/>
            <datalist id="names">@foreach (App\Http\Controllers\MedicineController::NAMES as $name)<option value="{{ $name }}">@endforeach</datalist>

            <div class="field quick-dose">
                <label for="f-quick">{{ __('What is on the prescription?') }}</label>
                <input id="f-quick" type="text" autocomplete="off" placeholder="{{ __('1+0+1 after food 7 days') }}" data-quick aria-describedby="quick-say">
                <p class="hint" id="quick-say" data-say aria-live="polite">{{ __('Type it here and the boxes below fill in by themselves.') }}</p>
            </div>

            <fieldset>
                <legend>{{ __('How many tablets, and when?') }}</legend>
                <div class="doses">
                    @foreach (['morning' => 'sunrise', 'noon' => 'sun', 'evening' => 'sunset', 'night' => 'moon'] as $slot => $icon)
                        @php $value = (float) old($slot, $medicine->{$slot} ?? 0); @endphp
                        <div class="dose-box {{ $value > 0 ? 'on' : '' }}" data-dose>
                            <x-icon :name="$icon"/>
                            <b>{{ __($slot) }}</b>
                            <span class="small soft">{{ clock($person->timeOf($slot)) }}</span>
                            <div class="step">
                                <button type="button" data-less aria-label="{{ __('Less, :slot', ['slot' => __($slot)]) }}"><x-icon name="minus"/></button>
                                <output class="num">{{ units($value) }}</output>
                                <button type="button" data-more aria-label="{{ __('More, :slot', ['slot' => __($slot)]) }}"><x-icon name="plus"/></button>
                            </div>
                            <label class="plain-number"><span class="hide">{{ __($slot) }}</span><input type="number" name="{{ $slot }}" value="{{ $value }}" min="0" max="10" step="0.25"></label>
                        </div>
                    @endforeach
                </div>
                @error('dose')<p class="error" role="alert">{{ $message }}</p>@enderror
            </fieldset>

            @if ($new)
                <fieldset class="often">
                    <legend>{{ __('How often?') }}</legend>
                    <div class="choice">
                        @foreach (App\Models\Medicine::EVERY as $every)<label><input type="radio" name="every" value="{{ $every }}" @checked((int) old('every', 1) === $every)>{{ Str::ucfirst(__('every.'.$every)) }}</label>@endforeach
                    </div>
                    <x-field name="first" type="date" :label="__('The next tablet is on')" :value="today()->toDateString()" :min="today()->toDateString()" :max="today()->addDays(80)->toDateString()"/>
                </fieldset>
            @endif

            <fieldset>
                <legend>{{ __('With food?') }}</legend>
                <div class="choice">
                    @foreach (App\Models\Medicine::FOOD as $food)
                        <label><input type="radio" name="food" value="{{ $food }}" @checked(old('food', $medicine->food) === $food)>{{ $food === 'any' ? __('Any time') : Str::ucfirst(__('food.'.$food)) }}</label>
                    @endforeach
                </div>
            </fieldset>

            <fieldset data-look>
                <legend>{{ __('What does it look like?') }}</legend>
                <div class="look">
                    <span class="big-pill" data-look-pill><x-pill :shape="old('shape', $medicine->shape)" :colour="old('colour', $medicine->colour)"/></span>
                    <div class="stack tight grow">
                        <div class="choice shapes">
                            @foreach (['round' => __('Round'), 'oval' => __('Oval'), 'capsule' => __('Capsule')] as $shape => $label)
                                <label title="{{ $label }}"><input type="radio" name="shape" value="{{ $shape }}" @checked(old('shape', $medicine->shape) === $shape)><x-pill :shape="$shape" :colour="old('colour', $medicine->colour)"/><span class="hide">{{ $label }}</span></label>
                            @endforeach
                        </div>
                        <div class="choice colours">
                            @foreach (App\Models\Medicine::COLOURS as $colour)
                                <label class="c-{{ $colour }}" title="{{ __('colour.'.$colour) }}"><input type="radio" name="colour" value="{{ $colour }}" @checked(old('colour', $medicine->colour) === $colour)><span class="hide">{{ __('colour.'.$colour) }}</span></label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </fieldset>

            <div class="two">
                @if ($new)<x-field name="stock" :label="__('Tablets at home')" inputmode="decimal" optional :hint="__('A warning comes when a week is left')"/>@endif
                <x-field name="days" :label="__('For how many days?')" :value="$medicine->courseDays()" inputmode="numeric" optional :hint="__('Empty means it goes on')"/>
            </div>

            <button class="btn big wide"><x-icon name="check"/>{{ $new ? __('Add the medicine') : __('Save') }}</button>
        </form>

        @unless ($new)
            <form method="post" action="{{ route('medicine.stop', [$person, $medicine]) }}">@csrf<button class="btn line wide"><x-icon name="pause"/>{{ __('Stop this medicine') }}</button></form>
            <details class="more">
                <summary class="bad">{{ __('Remove with its history') }}</summary>
                <form class="stack tight" method="post" action="{{ route('medicine.destroy', [$person, $medicine]) }}" data-ask="{{ __('Remove :name and all its old days?', ['name' => $medicine->name]) }}">
                    @csrf @method('delete')
                    <p>{{ __('Only for a medicine that was added by mistake. If it is finished, use the button above, then the old days stay correct.') }}</p>
                    <button class="btn red" data-hold>{{ __('Remove :name', ['name' => $medicine->name]) }}</button>
                    <p class="hint needs-js">{{ __('To delete, press and hold the button until it is full.') }}</p>
                </form>
            </details>
        @endunless
    </div>
</x-app>
