{{-- The questions about a person. Used by the new profile and by the edit page. --}}
@props(['person' => null, 'short' => false])
<fieldset>
    <legend>{{ __('Who is it in the family?') }}</legend>
    <div class="choice">
        @foreach (App\Http\Controllers\PersonController::RELATIONS as $relation)
            @continue($relation === 'Me' && $person && $person->owner_id !== auth()->id())
            <label><input type="radio" name="relation" value="{{ $relation }}" @checked(old('relation', $person?->relation) === $relation) required>{{ __($relation) }}</label>
        @endforeach
    </div>
    @error('relation')<p class="error">{{ $message }}</p>@enderror
</fieldset>
<x-field name="name" :label="__('Name')" :value="$person?->name" maxlength="60" required autocomplete="off"/>
<details class="more" @if (! $short || $errors->hasAny(['birth_year', 'sex', 'blood_group', 'conditions', 'allergies'])) open @endif>
    <summary>{{ __('For the doctor and the emergency card') }} @if ($short)<span class="soft small">{{ __('(can wait)') }}</span>@endif</summary>
    <div class="stack">
        <div class="two">
            <x-field name="birth_year" :label="__('Year of birth')" :value="$person?->birth_year" inputmode="numeric" maxlength="4" optional/>
            <x-field name="blood_group" :label="__('Blood group')" optional>
                <select id="f-blood_group" name="blood_group"><option value="">{{ __('Not known') }}</option>
                    @foreach (App\Http\Controllers\PersonController::BLOOD as $group)<option @selected(old('blood_group', $person?->blood_group) === $group)>{{ $group }}</option>@endforeach
                </select>
            </x-field>
        </div>
        <fieldset>
            <legend>{{ __('Sex') }}</legend>
            <div class="choice">@foreach (['female', 'male', 'other'] as $sex)<label><input type="radio" name="sex" value="{{ $sex }}" @checked(old('sex', $person?->sex) === $sex)>{{ __('sex.'.$sex) }}</label>@endforeach</div>
        </fieldset>
        <x-field name="conditions" :label="__('Health problems')" :value="$person?->conditions" maxlength="255" optional :hint="__('Like high blood pressure, diabetes, asthma')"/>
        <x-field name="allergies" :label="__('Allergies')" :value="$person?->allergies" maxlength="255" optional :hint="__('Medicines or food that must be avoided')"/>
    </div>
</details>
