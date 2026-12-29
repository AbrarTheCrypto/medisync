{{-- The blood bank on one page. For everyone: who can give to whom. For family members also: the own requests, who needs blood nearby, the donor card. --}}
@php
    use App\Support\BloodBank;
    use App\Support\BloodGroup;
    $what = fn ($one) => trans_choice('{1} :count bag|[2,*] :count bags', $one->bags, ['count' => num($one->bags)]).', '.$one->hospital;
    $rests = $donor?->restsUntil();
@endphp
<x-open :title="__('Blood bank')" :description="__('Who can give blood to whom, what to know before you give, and a way to reach donors in your district.')" nav="blood">
    <div class="page" id="page">
        <x-title :text="__('Blood bank')"><x-slot:sub>{{ __('Ask for blood, or say that you can give. A phone number is shown only after somebody has said yes.') }}</x-slot:sub></x-title>

        @if ($user && ! $user->isKnown())
            <x-needs-account>{{ __('To ask for blood or to help as a donor you need an account. It is free.') }}</x-needs-account>
        @elseif ($user)
            <div class="cols">
                <div class="stack">
                    <div class="ways">
                        <a class="btn big red" href="{{ route('blood', ['need' => 1]) }}"><x-icon name="droplet"/>{{ __('I need blood') }}</a>
                        @unless ($donor)<a class="btn big" href="{{ route('blood', ['give' => 1]) }}"><x-icon name="hand-heart"/>{{ __('I can give blood') }}</a>@endunless
                    </div>

                    @foreach ($mine as $one)
                        @php $count = BloodBank::donorsFor($one)->count(); @endphp
                        <article class="panel">
                            <header class="row">
                                <x-drop :group="$one->blood_group"/>
                                <div class="grow"><h2>{{ __('You asked for blood') }}</h2><p>{{ $what($one) }}<br><span class="soft">{{ __('Needed: :day', ['day' => nearDay($one->needed_on)]) }}</span></p></div>
                            </header>
                            @if ($one->answers->isNotEmpty())
                                <ul class="lines">
                                    @foreach ($one->answers as $answer)
                                        <li><x-icon name="circle-check" class="good"/>
                                            <span class="text"><b>{{ __(':name can give', ['name' => $answer->donor->user->firstName()]) }}</b><br><span class="num">{{ num($answer->donor->phone) }}</span></span>
                                            <a class="btn slim" href="tel:{{ $answer->donor->phone }}"><x-icon name="phone"/>{{ __('Call') }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                            <p class="soft">{{ $count
                                ? __('Donors in the district :district who see this now: :count', ['count' => num($count), 'district' => BloodBank::districts()[$one->district]])
                                : __('No donor in the district :district fits yet. Also call the blood bank of a hospital.', ['district' => BloodBank::districts()[$one->district]]) }}</p>
                            <form method="post" action="{{ route('blood.close', $one->id) }}" data-swap="page">@csrf<button class="btn line slim"><x-icon name="check"/>{{ __('We have the blood, close it') }}</button></form>
                        </article>
                    @endforeach

                    @if ($donor)
                        <section class="panel" aria-labelledby="h-nearby">
                            <h2 id="h-nearby">{{ __('Who needs your blood') }}</h2>
                            <ul class="lines">
                                @foreach ($promised as $one)
                                    <li><x-drop :group="$one->blood_group"/>
                                        <span class="text"><b>{{ __(':name waits for your call', ['name' => $one->user->firstName()]) }}</b>, <span class="num">{{ num($one->phone) }}</span><br>
                                            {{ $what($one) }}<br><span class="soft">{{ __('Needed: :day', ['day' => nearDay($one->needed_on)]) }}</span></span>
                                        <a class="btn slim" href="tel:{{ $one->phone }}"><x-icon name="phone"/>{{ __('Call') }}</a>
                                        <form method="post" action="{{ route('blood.take-back', $one->id) }}" data-swap="page">@csrf @method('delete')<button class="link">{{ __('I can not come') }}</button></form></li>
                                @endforeach
                                @foreach ($nearby as $one)
                                    <li><x-drop :group="$one->blood_group"/>
                                        <span class="text"><b>{{ $what($one) }}</b><br><span class="soft">{{ __('Needed: :day', ['day' => nearDay($one->needed_on)]) }}@if ($one->note)<br>{{ $one->note }}@endif</span></span>
                                        <form method="post" action="{{ route('blood.answer', $one->id) }}" data-swap="page">@csrf<button class="btn slim">{{ __('I can give') }}</button></form></li>
                                @endforeach
                                @if ($promised->isEmpty() && $nearby->isEmpty())<li class="soft">{{ $donor->canGiveNow() ? __('Nobody nearby needs it right now.') : __('You are not asked at the moment, see your card.') }}</li>@endif
                            </ul>
                        </section>
                    @endif
                </div>

                @if ($donor)
                    <section class="panel" aria-labelledby="h-card">
                        <h2 id="h-card">{{ __('Your donor card') }}</h2>
                        <div class="row">
                            <x-drop :group="$donor->blood_group" class="big"/>
                            <p class="grow">
                                @if (! $donor->is_ready)<x-tag is="later" :text="__('Paused')"/>
                                @elseif ($rests)<x-tag is="later" :text="__('You can give again from :day', ['day' => day($rests)])"/>
                                @else<x-tag is="done" :text="__('Ready to give')"/>@endif
                                <br>{{ BloodBank::districts()[$donor->district] }}, <span class="num">{{ num($donor->phone) }}</span>
                            </p>
                        </div>
                        {{-- js/app.js shows the button only where this phone can be reminded --}}
                        <div data-reminders><p class="soft" data-help></p><button class="btn line slim" type="button" data-remind hidden data-key="{{ App\Support\Push::publicKey() }}" data-ok="{{ __('Good. This phone reminds you from now on.') }}" data-no="{{ __('Notifications are off for this site. Allow them in the settings of the browser.') }}"><x-icon name="alarm-clock"/>{{ __('Tell me on this phone') }}</button></div>
                        <div class="row wrap">
                            @foreach ($donor->is_ready ? ['gave' => __('I gave blood today'), 'pause' => __('Pause')] : ['ready' => __('I am ready again')] as $tap => $label)
                                @continue($tap === 'gave' && $rests)
                                <form method="post" action="{{ route('donor.tap') }}" data-swap="page" @if ($tap === 'gave') data-ask="{{ __('Did you give blood today? Then the app asks you again in four months.') }}" @endif>@csrf @method('patch')<input type="hidden" name="tap" value="{{ $tap }}"><button class="btn line slim">{{ $label }}</button></form>
                            @endforeach
                        </div>
                        <div class="row wrap">
                            <a class="link" href="{{ route('blood', ['give' => 1]) }}"><x-icon name="pencil"/>{{ __('Change the card') }}</a>
                            <form method="post" action="{{ route('donor.delete') }}" data-ask="{{ __('Delete your donor card? What you promised is taken back too.') }}">@csrf @method('delete')<button class="link"><x-icon name="trash-2"/>{{ __('Delete the card') }}</button></form>
                        </div>
                    </section>
                @endif
            </div>
        @elseguest
            <div class="note asks"><x-icon name="droplet"/><div class="stack tight">
                <p>{{ __('To ask for blood or to help as a donor you need an account. It is free.') }}</p>
                <div class="row wrap"><a class="btn slim" href="{{ route('login') }}">{{ __('Log in') }}</a><a class="btn line slim" href="{{ route('register') }}">{{ __('Open an account') }}</a></div>
            </div></div>
        @endif

        <div class="cols blood-rules">
            <section class="panel" id="groups" aria-labelledby="h-groups">
                <h2 id="h-groups">{{ __('Who can give to whom') }}</h2>
                <nav class="groups" aria-labelledby="h-groups">
                    @foreach (BloodGroup::groups() as $one)<a class="num" href="{{ route('blood', ['group' => $one]) }}#groups" @if ($one === $group) aria-current="true" @endif>{{ BloodGroup::label($one) }}</a>@endforeach
                </nav>
                @if ($group)
                    <dl class="fits">
                        @foreach ([[__(':group can receive from', ['group' => BloodGroup::label($group)]), BloodGroup::canReceiveFrom($group)], [__(':group can give to', ['group' => BloodGroup::label($group)]), BloodGroup::canGiveTo($group)]] as [$label, $groups])
                            <dt>{{ $label }}</dt><dd class="row wrap">@foreach ($groups as $one)<span class="tag num">{{ BloodGroup::label($one) }}</span>@endforeach</dd>
                        @endforeach
                    </dl>
                @else
                    <p>{{ __('Tap a group.') }}</p>
                @endif
                <p class="soft">{{ __('The hospital tests the blood of both before it is given. So it is no problem when somebody does not know the group.') }}</p>
            </section>

            <section class="panel" aria-labelledby="h-before">
                <h2 id="h-before">{{ __('Before you give') }}</h2>
                <ul class="ticks">
                    @foreach ([
                        __('You are :from to :to years old and weigh at least :kilos kg.', ['from' => num(BloodBank::AGE[0]), 'to' => num(BloodBank::AGE[1]), 'kilos' => num(BloodBank::KILOS)]),
                        __('You feel healthy on that day.'),
                        __('The last time was four months ago or longer.'),
                        __('Do not go with an empty stomach. Eat something and drink water.'),
                        __('Rest for a while after it.'),
                    ] as $line)<li><x-icon name="check"/>{{ $line }}</li>@endforeach
                </ul>
                @if (BloodBank::BANKS)
                    <h2>{{ __('Phone numbers of blood banks') }}</h2>
                    <ul class="lines">
                        @foreach (BloodBank::BANKS as $bank)
                            @php [$name, $place] = $bank[app()->getLocale()]; @endphp
                            <li><span class="text"><b>{{ $name }}</b><br><span class="soft">{{ $place }}, <a href="{{ $bank['source'] }}" target="_blank" rel="noopener noreferrer">{{ __('Source') }}</a></span></span>
                                <a class="btn slim" href="tel:{{ preg_replace('/[^+0-9]/', '', $bank['phone']) }}" aria-label="{{ __('Call') }}: {{ $name }}"><x-icon name="phone"/>{{ num($bank['phone']) }}</a></li>
                        @endforeach
                    </ul>
                @endif
                @if (BloodBank::SOURCES)<p class="small soft">{{ __('Where the rules come from') }}: @foreach (BloodBank::SOURCES as $name => $url)<a href="{{ $url }}" target="_blank" rel="noopener noreferrer">{{ $name }}</a>@unless ($loop->last), @endunless @endforeach</p>@endif
            </section>
        </div>
    </div>
</x-open>
