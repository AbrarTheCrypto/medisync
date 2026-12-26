{{-- "I need blood" and the donor card. Group, district and phone number are the same in both. --}}
@php
    use App\Support\BloodBank;
    use App\Support\BloodGroup;
@endphp
<x-app :title="$asks ? __('I need blood') : __('Your donor card')" nav="blood">
    <div class="page narrow" id="page">
        <x-title :text="$asks ? __('I need blood') : __('Your donor card')" :back="route('blood')" :label="__('Blood bank')"/>

        <form class="stack" method="post" action="{{ $asks ? route('blood.ask') : route('donor.save') }}">
            @csrf @unless ($asks) @method('put') @endunless
            <fieldset>
                <legend>{{ $asks ? __('Which group is needed?') : __('Your blood group') }}</legend>
                <div class="choice groups">
                    @foreach (BloodGroup::groups() as $one)
                        <label class="num"><input type="radio" name="blood_group" value="{{ $one }}" @checked(old('blood_group', $asks ? $group : $donor?->blood_group) === $one) required>{{ BloodGroup::label($one) }}</label>
                    @endforeach
                </div>
                @error('blood_group')<p class="error">{{ $message }}</p>@enderror
            </fieldset>

            @if ($asks)
                <div class="two">
                    <x-field name="bags" :label="__('How many bags?')" :value="1" inputmode="numeric" maxlength="2" required/>
                    <x-field name="needed_on" type="date" :label="__('On which day?')" :value="today()->toDateString()" :min="today()->toDateString()" :max="today()->addDays(30)->toDateString()" required/>
                </div>
                <x-field name="hospital" :label="__('Hospital and ward')" maxlength="120" required/>
            @endif

            <x-field name="district" :label="__('District')">
                <select id="f-district" name="district" required @error('district') aria-invalid="true" @enderror>
                    <option value="">{{ __('Choose the district') }}</option>
                    @foreach (BloodBank::districts() as $key => $name)<option value="{{ $key }}" @selected(old('district', $known?->district) === $key)>{{ $name }}</option>@endforeach
                </select>
            </x-field>
            <x-field name="phone" type="tel" :label="__('Your phone number')" :value="$known?->phone" maxlength="20" autocomplete="tel" required
                :hint="$asks ? __('Only a donor who says yes sees it.') : __('Only a family sees it, after you tapped “I can give”.')"/>

            @if ($asks)
                <x-field name="note" :label="__('Note')" maxlength="200" optional :hint="__('Like: operation on Sunday morning')"/>
            @else
                <x-field name="last_given_on" type="date" :label="__('When did you give blood the last time?')" :value="$donor?->last_given_on?->toDateString()" :max="today()->toDateString()" optional :hint="__('Leave it empty if you never did')"/>
            @endif

            <button class="btn big wide {{ $asks ? 'red' : '' }}"><x-icon :name="$asks ? 'send' : 'check'"/>{{ $asks ? __('Ask the donors') : __('Save') }}</button>
        </form>
    </div>
</x-app>
