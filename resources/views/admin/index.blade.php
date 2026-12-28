<x-admin :title="__('What needs a decision')">
    <x-slot:sub>
        <a class="link" href="{{ route('admin.system') }}">
            @if ($wrong->isEmpty())
                <x-icon name="circle-check" class="good"/><span class="soft">{{ __('Everything on the site runs') }}</span>
            @else
                <x-icon name="circle-alert" class="bad"/><span>{{ __('Not right at the moment: :names', ['names' => $wrong->implode(', ')]) }}</span>
            @endif
            <x-icon name="chevron-right"/>
        </a>
    </x-slot:sub>

    <div class="cols">
        <div class="stack">
            @if ($pending->isEmpty() && $complaints->isEmpty())
                <div class="empty">@include('doodles.rest')<p>{{ __('Nothing is waiting. All papers and complaints are decided.') }}</p></div>
            @endif

            @if ($pending->isNotEmpty())
                <section class="stack tight" aria-labelledby="h-papers">
                    <h2 id="h-papers">{{ __('Papers to check') }} <span class="soft">{{ num($pending->count()) }}</span></h2>
                    @foreach ($pending as $doctor)
                        <article class="panel paper">
                            <a class="proof" href="{{ route('admin.certificate', $doctor) }}" target="_blank" rel="noopener"><img src="{{ route('admin.certificate', $doctor) }}" alt="{{ __('Certificate of :name', ['name' => $doctor->displayName()]) }}" loading="lazy" width="320" height="226"></a>
                            <div class="stack tight">
                                <header class="row apart wrap"><h3>{{ $doctor->displayName() }}</h3><x-waiting :since="$doctor->updated_at"/></header>
                                <p>{{ __('BMDC :no', ['no' => $doctor->bmdc_no]) }}<br><span class="soft">{{ __($doctor->specialty) }}, {{ $doctor->hospital }}, {{ $doctor->district }}</span></p>
                                @if ($twice->has($doctor->number()))<p class="bad strong">{{ __('Another account uses the same BMDC number. One of the two is not this doctor.') }}</p>@endif
                                <a class="link" href="https://verify.bmdc.org.bd/" target="_blank" rel="noopener noreferrer">{{ __('Compare with the BMDC register') }}</a>
                                <form method="post" action="{{ route('admin.decide', $doctor) }}" data-swap="decision">@csrf<input type="hidden" name="status" value="verified"><button class="btn wide"><x-icon name="badge-check"/>{{ __('Everything matches, verify') }}</button></form>
                                <details class="more"><summary>{{ __('Send back') }}</summary>
                                    <form class="stack tight" method="post" action="{{ route('admin.decide', $doctor) }}" data-swap="decision">@csrf<input type="hidden" name="status" value="rejected">
                                        <input type="text" name="admin_note" maxlength="255" required aria-label="{{ __('What is wrong?') }}" placeholder="{{ __('What is wrong? The doctor reads this.') }}">
                                        <button class="btn red line">{{ __('Send back') }}</button></form>
                                </details>
                            </div>
                        </article>
                    @endforeach
                </section>
            @endif

            @if ($complaints->isNotEmpty())
                <section class="stack tight" aria-labelledby="h-complaints">
                    <h2 id="h-complaints">{{ __('Complaints about doctors') }} <span class="soft">{{ num($complaints->count()) }}</span></h2>
                    @foreach ($complaints as $complaint)
                        <article class="panel">
                            <header class="row apart wrap"><h3>{{ $complaint->doctor->displayName() }}</h3><x-waiting :since="$complaint->created_at"/></header>
                            <blockquote>{{ $complaint->reason }}</blockquote>
                            <p class="small soft">{{ $complaint->user?->name ?? __('someone') }}, {{ nearDay($complaint->created_at) }}</p>
                            <div class="row wrap">
                                <form method="post" action="{{ route('admin.complaint', $complaint) }}" data-swap="decision">@csrf<input type="hidden" name="status" value="upheld"><button class="btn red slim">{{ __('Agree, 25 points less') }}</button></form>
                                <form method="post" action="{{ route('admin.complaint', $complaint) }}" data-swap="decision">@csrf<input type="hidden" name="status" value="dismissed"><button class="btn line slim">{{ __('Do not agree') }}</button></form>
                            </div>
                        </article>
                    @endforeach
                </section>
            @endif
        </div>

        <section aria-labelledby="h-log">
            <h2 id="h-log">{{ __('Decided so far') }}</h2>
            <ol class="history">
                @forelse ($decisions as $line)
                    <li>
                        <p>{{ $line->inWords() }}: <b>{{ $line->about }}</b></p>
                        @if ($line->note)<p>{{ $line->note }}</p>@endif
                        <p class="small soft">{{ $line->admin?->name ?? __('someone') }}, {{ nearDay($line->created_at) }}</p>
                    </li>
                @empty
                    <li class="soft">{{ __('Nothing yet') }}</li>
                @endforelse
            </ol>
        </section>
    </div>
</x-admin>
