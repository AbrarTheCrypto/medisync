<x-app :person="$person" :title="__('Ask :doctor', ['doctor' => $doctor->displayName()])" nav="doctor">
    <div class="page narrow" id="page">
        <x-title :text="__('Ask :doctor', ['doctor' => $doctor->displayName()])" :back="route('checkups', $person)" :label="__('Doctor')">
            <x-slot:sub>{{ $doctor->place() }}</x-slot:sub>
            <x-trust :score="$score"/>
        </x-title>

        <form class="stack" method="post" action="{{ route('checkup.store', [$person, $doctor]) }}">
            @csrf
            <x-field name="question" :label="__('Your question about :name', ['name' => $person->name])" :hint="__('What worries you, since when, and what you already tried.')">
                <textarea id="f-question" name="question" minlength="10" maxlength="1000" required aria-describedby="f-question-help" @error('question') aria-invalid="true" @enderror>{{ old('question') }}</textarea>
            </x-field>
            @if ($doctor->isSample())
            <p class="note"><x-icon name="info"/><span>{{ __('An invented doctor. The app answers at once, from the last measurement and its own rules, no person reads the question. With chest pain, trouble breathing or a weak arm, call 999.') }}</span></p>
            <button class="btn big wide"><x-icon name="send"/>{{ __('Send') }}</button>
            @else
            <label class="tick"><input type="checkbox" name="agree" value="1" required>
                <span><b>{{ __('The doctor may see the report') }}</b><br><span class="soft small">{{ __('Readings of 30 days, medicines and health notes. It ends when you close the question, at the latest after :n days.', ['n' => num(App\Models\Checkup::OPEN_DAYS)]) }}</span></span></label>
            @error('agree')<p class="error">{{ $message }}</p>@enderror
            <p class="note warn"><x-icon name="triangle-alert"/><span>{{ __('An answer can take a day or more. With chest pain, trouble breathing or a weak arm, call 999.') }}</span></p>
            <button class="btn big wide"><x-icon name="send"/>{{ __('Send to the doctor') }}</button>
            @endif
        </form>
    </div>
</x-app>
