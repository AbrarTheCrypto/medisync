@php $can = auth()->user()->can('manage', $person); @endphp
<x-app :person="$person" :title="__('Alarms')" nav="alarms">
    <div class="page" id="page">
        <x-title :text="__('Medicines')"/>
        <x-medicine-nav :person="$person" now="alarms"/>
            
        <p class="soft">{{ __('One alarm for each time of day, with its own name. Not one for each medicine.') }}</p>

        <div class="cols">
            <div class="stack">
                <x-reminders class="again"/>

                @if ($alarms->isEmpty())
                    <div class="empty"><x-icon name="alarm-clock"/><h2>{{ __('No medicines yet') }}</h2><p>{{ __('Add a medicine first. Its times show up here.') }}</p>
                        @if ($can)<a class="btn" href="{{ route('medicine.create', $person) }}">{{ __('Add a medicine') }}</a>@endif</div>
                @endif

                <ul class="alarms">
                    @foreach ($alarms as $alarm)
                        <li>
                            <div class="clock-face" aria-hidden="true">{{ num($alarm->at->format('g:i')) }}<small>{{ isBangla() ? dayPart($alarm->at->hour) : $alarm->at->format('A') }}</small></div>
                            <div class="grow">
                                <h2>{{ $alarm->label }}</h2>
                                <p class="soft">{{ $alarm->every === 1 ? __('Every day at :time', ['time' => clock($alarm->at)]) : Str::ucfirst(__('every.'.$alarm->every)).': '.day($alarm->at, weekday: true).', '.clock($alarm->at) }}</p>
                                <div class="row wrap">
                                    @if ($alarm->every === 1)<a class="btn line slim" data-for="ios" href="shortcuts://run-shortcut?name={{ rawurlencode(config('app.name').' Alarm') }}&input=text&text={{ rawurlencode($alarm->at->format('H:i').'|'.$alarm->label) }}"><x-icon name="smartphone"/>{{ __('Set on iPhone') }}</a>@endif
                                    <a class="btn line slim" @if ($alarm->every === 1) data-for="android" @endif target="_blank" rel="noopener noreferrer" href="https://calendar.google.com/calendar/render?action=TEMPLATE&text={{ rawurlencode($alarm->label) }}&dates={{ $alarm->at->format('Ymd\THis') }}/{{ $alarm->at->copy()->addMinutes(15)->format('Ymd\THis') }}&ctz=Asia/Dhaka&recur={{ rawurlencode($alarm->rule) }}"><x-icon name="calendar-plus"/>{{ __('Google Calendar') }}</a>
                                    <button class="btn line slim" type="button" data-copy="{{ $alarm->label }}" data-done="{{ __('Name copied') }}"><x-icon name="copy"/>{{ __('Copy the name') }}</button>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>

                @if ($alarms->isNotEmpty())
                    <a class="link" href="{{ route('alarms.calendar', $person) }}" download><x-icon name="download"/>{{ __('All of them in one calendar file (.ics)') }}</a>
                @endif

                <section class="panel" aria-labelledby="h-how">
                    <h2 id="h-how">{{ __('How to set them') }}</h2>
                    <details class="more" data-for="ios">
                        <summary>{{ __('iPhone: make the shortcut once') }}</summary>
                        <div class="stack tight">
                            <p>{{ __('A website can not write into the Clock app by itself. This small shortcut does it. Make it once and every alarm button above works.') }}</p>
                            <ol class="steps">
                                <li>{{ __('Open the Shortcuts app and tap +.') }}</li>
                                <li>{{ __('Give it the name “:name”, exactly like this.', ['name' => config('app.name').' Alarm']) }}</li>
                                <li>{{ __('Add “Split Text”. Input: Shortcut Input. Separator: Custom, and type “|”') }}</li>
                                <li>{{ __('Add “Get Item from List” and choose First Item.') }}</li>
                                <li>{{ __('Add “Get Dates from Input” with that item.') }}</li>
                                <li>{{ __('Add “Get Item from List” again: from Split Text, choose Last Item.') }}</li>
                                <li>{{ __('Add “Create Alarm”. Time: Dates. Label: the last item. Repeat: every day.') }}</li>
                            </ol>
                        </div>
                    </details>
                    <details class="more" data-for="android">
                        <summary>{{ __('Android: calendar or clock') }}</summary>
                        <div class="stack tight">
                            <p>{{ __('Google Calendar: the button opens a daily reminder with the name and the time filled in. Tap Save.') }}</p>
                            <p>{{ __('Clock app: tap Copy the name, open the clock, tap + and set the time, then paste the name as the label.') }}</p>
                        </div>
                    </details>
                </section>
            </div>

            <section class="panel" aria-labelledby="h-times">
                <h2 id="h-times">{{ __('The times of the day') }}</h2>
                @if ($can)
                    <form class="stack tight" method="post" action="{{ route('alarms.update', $person) }}" data-swap="page">
                        @csrf @method('put')
                        @foreach (App\Models\Person::SLOTS as $slot)
                            <x-field :name="$slot.'_time'" type="time" :label="Str::ucfirst(__($slot))" :value="$person->timeOf($slot)" required/>
                        @endforeach
                        <button class="btn">{{ __('Save the times') }}</button>
                    </form>
                @else
                    <ul class="lines">@foreach (App\Models\Person::SLOTS as $slot)<li><span class="text">{{ Str::ucfirst(__($slot)) }}</span><b>{{ clock($person->timeOf($slot)) }}</b></li>@endforeach</ul>
                @endif
            </section>
        </div>
    </div>
</x-app>
