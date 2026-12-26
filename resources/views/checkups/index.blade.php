@php
    $can = auth()->user()->can('manage', $person);
    $samples = $doctors->contains(fn ($row) => $row->doctor->isSample());
@endphp
<x-app :person="$person" :title="__('Doctor')" nav="doctor">
    <div class="page" id="page">
        <x-title :text="__('Ask a doctor')">
            <x-slot:sub>{{ $samples ? __('Doctors marked as an example are invented, the app answers for them at once. Not for emergencies: then call 999.') : __('Every doctor here sent a certificate and an admin checked it. Not for emergencies: then call 999.') }}</x-slot:sub>
        </x-title>

        @if ($checkups->isNotEmpty())
            <section class="stack asked" aria-labelledby="h-asked">
                <h2 id="h-asked">{{ __('Your questions') }}</h2>
                @foreach ($checkups as $checkup)
                    <article class="panel" id="checkup-{{ $checkup->id }}">
                        <header class="row apart wrap">
                            <h3>{{ $checkup->doctorName() }} @if ($checkup->doctor?->isSample())<span class="tag">{{ __('Example') }}</span>@endif</h3>
                            <x-progress :checkup="$checkup"/>
                        </header>
                        <p class="soft">{{ $checkup->question }}</p>
                        @if ($checkup->advice)
                            <blockquote>{{ $checkup->advice }}</blockquote>
                            <div class="row wrap">
                                @if ($checkup->next_visit)<span class="tag"><x-icon name="calendar-days"/>{{ __('Next visit: :day', ['day' => day($checkup->next_visit)]) }}</span>@endif
                            </div>
                        @endif
                        @if ($can && ! $checkup->doctor?->isSample())
                            <footer class="row wrap">
                                @if ($checkup->isOpen())
                                    <form method="post" action="{{ route('checkup.close', [$person, $checkup]) }}">@csrf<button class="btn line slim"><x-icon name="lock"/>{{ __('Close, the doctor sees nothing more') }}</button></form>
                                @else
                                    <span class="row soft small"><x-icon name="lock"/>{{ __('Closed. The doctor can not open the report.') }}</span>
                                @endif
                                @if ($checkup->doctor)
                                <button class="link" type="button" popovertarget="complaint-{{ $checkup->id }}"><x-icon name="flag"/>{{ __('Complain about this doctor') }}</button>
                                <div class="menu ask" id="complaint-{{ $checkup->id }}" popover>
                                    <h3>{{ __('What happened?') }}</h3>
                                    <form class="stack tight" method="post" action="{{ route('checkup.complaint', [$person, $checkup]) }}">
                                        @csrf
                                        <textarea name="reason" minlength="10" maxlength="500" required aria-label="{{ __('What happened?') }}" placeholder="{{ __('Asked for money, rude, wrong name or something else') }}"></textarea>
                                        <button class="btn red wide">{{ __('Send to the admin') }}</button>
                                    </form>
                                </div>
                                @endif
                            </footer>
                        @endif
                    </article>
                @endforeach
            </section>
        @endif

        <section aria-labelledby="h-doctors">
            <div class="row apart wrap">
                <h2 id="h-doctors">{{ $samples ? __('Doctors') : __('Verified doctors') }}</h2>
                <form method="get" class="row">
                    <label class="hide" for="specialty">{{ __('Kind of doctor') }}</label>
                    <select id="specialty" name="specialty" data-send>
                        <option value="">{{ __('All kinds') }}</option>
                        @foreach (App\Models\Doctor::SPECIALTIES as $kind)<option value="{{ $kind }}" @selected(request('specialty') === $kind)>{{ __($kind) }}</option>@endforeach
                    </select>
                    <noscript><button class="btn slim">{{ __('Show') }}</button></noscript>
                </form>
            </div>
            @if ($person->is_sample && ! $samples)<p class="soft">{{ __('This is an example. Add your own family, then you can ask a doctor.') }}</p>@endif
            <ul class="lines doctors">
                @forelse ($doctors as $row)
                    <li>
                        <x-trust :score="$row->score"/>
                        <div class="text">
                            <h3>{{ $row->doctor->displayName() }} @if ($row->doctor->isSample())<span class="tag">{{ __('Example') }}</span>@else<x-icon name="badge-check" class="good"/>@endif</h3>
                            <p class="soft">{{ $row->doctor->place() }}</p>
                            <p class="small soft">{{ __('BMDC :no', ['no' => $row->doctor->bmdc_no]) }}</p>
                        </div>
                        @if ($can && (! $person->is_sample || $row->doctor->isSample()))<a class="btn slim" href="{{ route('checkup.create', [$person, $row->doctor]) }}" aria-label="{{ __('Ask :doctor', ['doctor' => $row->doctor->displayName()]) }}">{{ __('Ask') }}</a>@endif
                    </li>
                @empty
                    <li class="soft">{{ request('specialty') ? __('No doctor of this kind yet. Choose another one.') : __('No verified doctor yet. Until then call the health line of the government, day and night.') }} <a class="btn line slim" href="tel:16263"><x-icon name="phone"/>{{ num(16263) }}</a></li>
                @endforelse
            </ul>
            <p class="small soft">{{ __('The number is the open score: certificate, answers and speed.') }} <a href="{{ route('rules') }}#doctor">{{ __('How is it counted?') }}</a></p>
        </section>
    </div>
</x-app>
