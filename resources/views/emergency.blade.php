@php
    $me = auth()->user();
    $can = $me->can('manage', $person);
@endphp
<x-app :person="$person" :title="__('Emergency')" nav="emergency">
    <div class="page" id="page">
        <h1 class="hide">{{ __('Emergency') }}</h1>
        <a class="call-999" href="tel:999"><x-icon name="phone"/><b>{{ num(999) }}</b><span>{{ __('Ambulance, fire, police. Free, day and night.') }}</span></a>

        <section class="group is-now">
            <h2>{{ __('What happened?') }}</h2>
            <x-topics :topics="$topics"/>
            <a class="link" href="{{ route('first-aid') }}">{{ __('All topics') }}<x-icon name="chevron-right"/></a>
        </section>

        <div class="cols">
            <div class="stack">
                <section class="panel" aria-labelledby="h-people">
                    <h2 id="h-people">{{ __('Call the family') }}</h2>
                    <ul class="lines">
                        @forelse ($person->contacts as $contact)
                            <li>
                                <span class="text"><b>{{ $contact->name }}</b>@if ($contact->relation)<span class="soft">, {{ $contact->relation }}</span>@endif<br><span class="num">{{ num($contact->phone) }}</span></span>
                                <a class="btn slim" href="tel:{{ preg_replace('/[^+0-9]/', '', $contact->phone) }}" aria-label="{{ __('Call') }}: {{ $contact->name }}"><x-icon name="phone"/>{{ __('Call') }}</a>
                                @if ($can)
                                    <form method="post" action="{{ route('contact.destroy', [$person, $contact]) }}" data-ask="{{ __('Remove the number of :name?', ['name' => $contact->name]) }}">@csrf @method('delete')<button class="round" aria-label="{{ __('Remove :name', ['name' => $contact->name]) }}"><x-icon name="x"/></button></form>
                                @endif
                            </li>
                        @empty
                            <li class="soft">{{ __('No numbers yet. Add two people who answer fast.') }}</li>
                        @endforelse
                    </ul>
                    @if ($can && $person->contacts->count() < 6)
                        <details class="more" @if ($errors->hasAny(['name', 'relation', 'phone']) || $person->contacts->isEmpty()) open @endif>
                            <summary>{{ __('Add a number') }}</summary>
                            <form class="stack tight" method="post" action="{{ route('contact.store', $person) }}" data-swap="page">
                                @csrf
                                <x-field name="name" :label="__('Name')" maxlength="60" required autocomplete="off"/>
                                <x-field name="relation" :label="__('Who is it?')" maxlength="30" optional autocomplete="off"/>
                                <x-field name="phone" type="tel" :label="__('Phone number')" maxlength="20" required autocomplete="off"/>
                                <button class="btn">{{ __('Save the number') }}</button>
                            </form>
                        </details>
                    @endif
                </section>

                <section class="panel" aria-labelledby="h-where">
                    <h2 id="h-where">{{ __('Tell where you are') }}</h2>
                    <button class="btn line" type="button" data-where data-text="{{ __('I need help. I am here:') }}" data-fail="{{ __('The place could not be found. Allow location for this site and try again.') }}"><x-icon name="map-pin"/>{{ __('Make my map link') }}</button>
                    <div data-where-out class="row wrap" hidden>
                        <a class="btn slim" data-where-sms><x-icon name="message-circle"/>{{ __('Send as SMS') }}</a>
                        <a class="btn line slim" data-where-map target="_blank" rel="noopener noreferrer"><x-icon name="map-pin"/>{{ __('Open the map') }}</a>
                    </div>
                    <a class="link" target="_blank" rel="noopener noreferrer" href="https://www.google.com/maps/search/?api=1&query=hospital"><x-icon name="hospital"/>{{ __('Hospitals near me on Google Maps') }}</a>
                </section>
            </div>

            <div class="stack">
                <a class="note" href="{{ route('blood', ['need' => $person->blood_group ?? 1]) }}"><x-icon name="droplet"/><span><b>{{ $person->blood_group ? __('Blood group :group, blood is needed', ['group' => $person->blood_group]) : __('Blood is needed') }}</b><br>{{ __('Ask the donors in your district') }}</span></a>
                <section class="panel" aria-labelledby="h-card">
                    <h2 id="h-card">{{ __('Emergency card') }}</h2>
                    <p class="soft">{{ __('A code for the wallet. A stranger who scans it sees only what helps: blood group, allergies, medicines and family numbers.') }}</p>
                    @if ($person->card_code)
                        <div data-qr="{{ route('card', $person->card_code) }}" class="qr" role="img" aria-label="{{ __('Code to scan') }}"></div>
                        <a class="btn slim" href="{{ route('card', $person->card_code) }}" target="_blank" rel="noopener"><x-icon name="eye"/>{{ __('See the card') }}</a>
                    @endif
                    @if ($me->can('own', $person) && ! $me->isKnown())
                        <x-needs-account/>
                    @elseif ($me->can('own', $person))
                        <div class="row wrap">
                            @foreach ($person->card_code ? [[0, __('Turn off')], [1, __('New code')]] : [[1, __('Turn the card on')]] as [$on, $label])
                                <form method="post" action="{{ route('card.toggle', $person) }}">@csrf<input type="hidden" name="on" value="{{ $on }}"><button class="btn line slim">{{ $label }}</button></form>
                            @endforeach
                        </div>
                    @elseif (! $person->card_code)
                        <p class="note"><x-icon name="lock"/><span>{{ __('Only the owner can turn it on.') }}</span></p>
                    @endif
                    @if ($can && ! $person->blood_group)<a class="link" href="{{ route('person.edit', $person) }}"><x-icon name="pencil"/>{{ __('The blood group is missing, add it') }}</a>@endif
                </section>
                <section class="panel" aria-labelledby="h-line">
                    <h2 id="h-line">{{ __('Not sure? Talk to a doctor') }}</h2>
                    <p class="soft">{{ __('Shastho Batayon, the health line of the government, day and night. If nobody answers: 999 or the nearest hospital.') }}</p>
                    <a class="btn line slim" href="tel:16263"><x-icon name="phone"/>{{ num(16263) }}</a>
                </section>
            </div>
        </div>
    </div>
</x-app>
