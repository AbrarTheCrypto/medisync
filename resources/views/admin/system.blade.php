<x-admin :title="__('How the site is doing')">
    <div class="cols">
        <section aria-labelledby="h-checks">
            <h2 id="h-checks">{{ __('Checked just now') }}</h2>
            <ul class="lines checks">
                @foreach ($checks as $check)
                    <li>
                        <x-icon :name="match ($check->ok) { true => 'circle-check', false => 'x', null => 'info' }" :class="match ($check->ok) { true => 'good', false => 'bad', null => 'soft' }"/>
                        <div class="text">
                            <h3>{{ $check->name }}@if ($check->ok !== null)<span class="hide">, {{ $check->ok ? __('All right') : __('Not right') }}</span>@endif</h3>
                            <p>{{ $check->now }}</p>
                            @if ($check->fix)<p><b>{{ __('What to do') }}:</b> {{ $check->fix }}</p>@endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </section>

        <div class="stack">
            <section class="panel" aria-labelledby="h-now">
                <h2 id="h-now">{{ __('In numbers') }}</h2>
                <dl class="stats">
                    @foreach ($numbers as $name => $number)<div><dt>{{ $name }}</dt><dd>{{ num($number) }}</dd></div>@endforeach
                </dl>
                <p class="small soft">{{ __('Invented examples do not count.') }}</p>
            </section>
            <section class="panel" aria-labelledby="h-days">
                <h2 id="h-days">{{ __('Entries of the last :n days', ['n' => num($days->count())]) }}</h2>
                <p class="small soft">{{ __('Readings and medicines marked as taken, counted together.') }}</p>
                <table class="days">
                    @foreach ($days as $day)
                        <tr><th scope="row">{{ nearDay($day->day) }}</th><td><progress max="{{ max(1, $days->max('entries')) }}" value="{{ $day->entries }}" aria-hidden="true"></progress></td><td class="n">{{ num($day->entries) }}</td></tr>
                    @endforeach
                </table>
            </section>
        </div>
    </div>
</x-admin>
