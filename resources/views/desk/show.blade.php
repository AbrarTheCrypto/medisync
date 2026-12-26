<x-staff :title="$checkup->person->name">
    <div class="page" id="page">
        <h1 class="hide">{{ __('Health report') }}: {{ $checkup->person->name }}</h1>
        <a class="back" href="{{ route('desk') }}"><x-icon name="arrow-left"/>{{ __('Questions for you') }}</a>
        <section class="note asks"><x-icon name="message-circle"/><div><h2>{{ __('The question') }}</h2><p>{{ $checkup->question }}</p><p class="small soft">{{ $checkup->asker?->name ?? __('someone') }}, {{ num($checkup->created_at->diffForHumans()) }}</p></div></section>
        <div class="cols">
            @include('components.report', $report)
            <aside class="stack sticky">
                <form class="panel" method="post" action="{{ route('desk.answer', $checkup) }}">
                    @csrf
                    <x-field name="advice" :label="__('Your answer')" :hint="__('Simple words. The family reads it, not a colleague.')"><textarea id="f-advice" name="advice" minlength="5" maxlength="2000" required aria-describedby="f-advice-help">{{ old('advice', $checkup->advice) }}</textarea></x-field>
                    <x-field name="next_visit" type="date" :label="__('Next visit')" :value="$checkup->next_visit?->toDateString()" :min="today()->addDay()->toDateString()" optional/>
                    <button class="btn big wide"><x-icon name="send"/>{{ $checkup->answered_at ? __('Save the answer') : __('Send the answer') }}</button>
                </form>
            </aside>
        </div>
    </div>
</x-staff>
