{{-- The health report, for the family (report.blade.php) and for the doctor (desk/show.blade.php). What it shows comes from Support/Report. --}}
<article class="report">
    <header class="row wrap">
        <x-face :person="$person" class="big"/>
        <div class="grow">
            <h2>{{ $person->name }}</h2>
            <p>{{ $person->about() }}</p>
            @if ($person->blood_group)<p>{{ __('Blood group :group', ['group' => $person->blood_group]) }}</p>@endif
            <p class="soft">{{ day($since) }} - {{ day(today()) }}</p>
        </div>
        @if ($score)<p class="center"><span class="score">{{ num($score['score']) }}</span><br><span class="soft small">{{ __('Care score') }}</span></p>@endif
    </header>

    <dl class="stats wide">
        <div><dt>{{ __('Average pressure') }}</dt><dd>{{ $average ? num($average['systolic'].'/'.$average['diastolic']) : '-' }}</dd></div>
        <div><dt>{{ __('Mornings') }}</dt><dd>{{ $morning ? num($morning['systolic'].'/'.$morning['diastolic']) : '-' }}</dd></div>
        <div><dt>{{ __('Evenings') }}</dt><dd>{{ $evening ? num($evening['systolic'].'/'.$evening['diastolic']) : '-' }}</dd></div>
        <div><dt>{{ __('Below :bp', ['bp' => num($person->target_systolic.'/'.$person->target_diastolic)]) }}</dt><dd>{{ $bp->isNotEmpty() ? num((int) round($atTarget / $bp->count() * 100)).'%' : '-' }}</dd></div>
        <div><dt>{{ __('Highest') }}</dt><dd>{{ $highest ? num($highest->systolic.'/'.$highest->diastolic) : '-' }}</dd></div>
        <div><dt>{{ __('Readings') }}</dt><dd>{{ num($bp->count()) }}</dd></div>
    </dl>

    @if ($bp->count() > 1)<x-bp-chart :person="$person" :readings="$bp" :days="30"/>@endif

    <div class="two">
        <section><h3>{{ __('Health problems') }}</h3><p>{{ $person->conditions ?? __('None written') }}</p></section>
        <section><h3>{{ __('Allergies') }}</h3><p class="{{ $person->allergies ? 'bad strong' : '' }}">{{ $person->allergies ?? __('None written') }}</p></section>
    </div>

    <section>
        <h3>{{ __('Medicines') }}</h3>
        <div class="scroll"><table>
            <thead><tr><th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Dose') }}</th><th scope="col">{{ __('Food') }}</th><th scope="col">{{ __('Since') }}</th></tr></thead>
            <tbody>@forelse ($medicines as $medicine)<tr><td>{{ $medicine->name }}</td><td class="num">{{ $medicine->dose() }}</td><td>{{ $medicine->food === 'any' ? '-' : __('food.'.$medicine->food) }}</td><td>{{ day($medicine->starts_at) }}</td></tr>@empty<tr><td colspan="4">{{ __('None written') }}</td></tr>@endforelse</tbody>
        </table></div>
        @if ($week->sum('total'))
            <h3>{{ __('Taken in the last seven days') }}</h3>
            <ol class="week">
                @foreach ($week as $day)<li><x-ring :day="$day"/>{{ shortDay($day->day) }} <b>{{ $day->total ? num($day->taken.'/'.$day->total) : '-' }}</b></li>@endforeach
            </ol>
        @endif
    </section>

    <div class="two">
        @if ($sugar->isNotEmpty())<section><h3>{{ __('Sugar') }}</h3><ul>@foreach ($sugar->take(5) as $r)<li>{{ day($r->taken_at) }}: <b class="num">{{ num($r->value) }}</b> mmol/L @if ($r->context)<span class="soft">{{ __('meal.'.$r->context) }}</span>@endif</li>@endforeach</ul></section>@endif
        @if ($weight->isNotEmpty())<section><h3>{{ __('Weight') }}</h3><ul>@foreach ($weight->take(5) as $r)<li>{{ day($r->taken_at) }}: <b class="num">{{ num($r->value) }}</b> {{ __('kg') }}</li>@endforeach</ul></section>@endif
        @if ($symptoms->isNotEmpty())<section><h3>{{ __('Symptoms') }}</h3><ul>@foreach ($symptoms->take(8) as $r)<li>{{ day($r->taken_at) }}: {{ $r->note }}</li>@endforeach</ul></section>@endif
    </div>

    @if ($bp->isNotEmpty())
        <details class="more">
            <summary>{{ __('All pressure readings') }}</summary>
            <ul class="numbers-list">@foreach ($bp as $r)<li><span class="soft">{{ num($r->taken_at->format('j/n')) }} {{ num($r->taken_at->format('H:i')) }}</span> <b class="num">{{ num($r->systolic.'/'.$r->diastolic) }}</b></li>@endforeach</ul>
        </details>
    @endif
    <p class="small soft">{{ __('Written at home by the family. It helps a doctor to decide and does not replace an examination.') }}</p>
</article>
