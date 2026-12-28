<x-app :person="$person" :title="__('Change the profile')">
    <div class="page narrow" id="page">
        <x-title :text="__('Change the profile')" :back="route('today', $person)" :label="$person->name"/>
        <form class="stack" method="post" action="{{ route('person.update', $person) }}">
            @csrf @method('put')
            <x-person-fields :person="$person"/>
            <fieldset>
                <legend>{{ __('Pressure target from the doctor') }}</legend>
                <div class="two">
                    <x-field name="target_systolic" :label="__('Upper, below')" :value="$person->target_systolic" inputmode="numeric" maxlength="3" required/>
                    <x-field name="target_diastolic" :label="__('Lower, below')" :value="$person->target_diastolic" inputmode="numeric" maxlength="3" required/>
                </div>
                <p class="hint soft small">{{ __('130/80 is the usual target. Change it only if a doctor said another number.') }}</p>
            </fieldset>
            <button class="btn big wide"><x-icon name="check"/>{{ __('Save') }}</button>
        </form>
        @can('own', $person)
            <details class="more" @if ($errors->has('name_again')) open @endif>
                <summary class="bad"><x-icon name="trash-2"/>{{ __('Delete this profile') }}</summary>
                <form class="stack tight" method="post" action="{{ route('person.destroy', $person) }}" data-ask="{{ __('Delete the profile of :name for ever?', ['name' => $person->name]) }}">
                    @csrf @method('delete')
                    <p>{{ __('Every reading, medicine, permission and doctor answer of :name is deleted. This can not be undone.', ['name' => $person->name]) }}</p>
                    <x-field name="name_again" :label="__('Type the name :name to be sure', ['name' => $person->name])" autocomplete="off" required/>
                    <button class="btn red" data-hold>{{ __('Delete for ever') }}</button>
                    <p class="hint needs-js">{{ __('To delete, press and hold the button until it is full.') }}</p>
                </form>
            </details>
        @endcan
    </div>
</x-app>
