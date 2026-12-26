{{-- The frame around every page about a person. On a phone: the name at the top and five buttons at the bottom. On a computer: a side bar.
     The easy screen has only the name at the top, also on a computer. --}}
@props(['person' => null, 'title', 'nav' => null, 'focus' => false, 'easy' => false])
@php
    $user = auth()->user();
    $people = $user->family();
    $current = $person ?? $people->firstWhere('id', session('person')) ?? $people->first();
    $links = $current ? [
        'today' => ['house', __('Today'), route('today', $current)],
        'records' => ['activity', __('Records'), route('records', $current)],
        'medicines' => ['pill', __('Medicines'), route('medicines', $current)],
        'first-aid' => ['cross', __('First aid'), route('first-aid')],
        'doctor' => ['stethoscope', __('Ask a doctor'), route('checkups', $current)],
        'blood' => ['droplet', __('Blood bank'), route('blood')],
        'alarms' => ['alarm-clock', __('Alarms'), route('alarms', $current)],
        'report' => ['file-text', __('Report for a doctor'), route('report', $current)],
        'family' => ['shield-check', __('Family and permission'), route('family', $current)],
    ] : ['first-aid' => ['cross', __('First aid'), route('first-aid')], 'blood' => ['droplet', __('Blood bank'), route('blood')]];
@endphp
<x-html :title="$title" class="{{ $easy ? 'easy' : 'with-side' }} {{ $focus ? 'focus' : '' }}">
    <x-demo-bar/>

    <aside class="side">
        <a class="brand" href="{{ route('app') }}"><img src="{{ asset('img/icon.svg') }}" alt="" width="36" height="36">{{ config('app.name') }}</a>
        @if ($current)<a class="sos" href="{{ route('emergency', $current) }}"><x-icon name="phone"/>{{ isBangla() ? 'জরুরি' : 'SOS' }}</a>@endif
        <nav class="people" aria-label="{{ __('Profiles') }}"><x-people :people="$people" :current="$current"/></nav>
        <nav aria-label="{{ __('Main menu') }}">
            @foreach ($links as $key => [$icon, $label, $url])
                <a href="{{ $url }}" @if ($nav === $key) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}</a>
            @endforeach
        </nav>
        <div class="foot">
            <div class="row"><x-switches round/></div>
            <a href="{{ route('account') }}"><x-icon name="settings"/>{{ __('Settings') }}</a>
            <form method="post" action="{{ route('logout') }}">@csrf<button><x-icon name="log-out"/>{{ __('Log out') }}</button></form>
        </div>
    </aside>

    <div class="body">
        <header class="bar">
            <button class="who" type="button" popovertarget="menu" aria-label="{{ $current?->name ?? $user->name }}, {{ __('Open the menu') }}">
                @if ($current)<x-face :person="$current" class="small"/>@else<x-icon name="user-round"/>@endif
                <span>{{ $current?->name ?? $user->name }}</span><x-icon name="chevron-down"/>
            </button>
            <div class="menu" id="menu" popover>
                <x-people :people="$people" :current="$current"/>
                <hr>
                @foreach (array_slice($links, $easy ? 1 : 4) as [$icon, $label, $url])
                    <a class="item" href="{{ $url }}"><x-icon :name="$icon"/>{{ $label }}</a>
                @endforeach
                <hr>
                <a class="item" href="{{ route('account') }}"><x-icon name="settings"/>{{ __('Settings') }}</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="item"><x-icon name="log-out"/>{{ __('Log out') }}</button></form>
            </div>
            <button class="round day" type="button" data-theme-toggle aria-pressed="false" aria-label="{{ __('Dark mode') }}"><x-icon name="moon"/><x-icon name="sun"/></button>
            @if ($current)<a class="sos" href="{{ route('emergency', $current) }}"><x-icon name="phone"/>{{ isBangla() ? 'জরুরি' : 'SOS' }}</a>@endif
        </header>

        @if ($current?->is_sample && $person)
            <div class="sample">
                <p><b>{{ __('This is an example.') }}</b> {{ __(':name is invented. Look around and try everything.', ['name' => $current->name]) }}</p>
                <div class="row wrap">
                    <a class="btn slim" href="{{ route('person.create') }}">{{ __('Add my family') }}</a>
                    <form method="post" action="{{ route('sample.destroy') }}">@csrf @method('delete')<button class="link">{{ __('Remove the example') }}</button></form>
                </div>
            </div>
        @endif

        <main id="main" tabindex="-1">{{ $slot }}</main>
        <x-maker/>
    </div>

    @if ($current)
        <nav class="tabs" aria-label="{{ __('Main menu') }}">
            @foreach (array_slice($links, 0, 4) as $key => [$icon, $label, $url])
                @if ($loop->index === 2 && $user->can('manage', $current))
                    <a class="add" href="{{ route('reading.create', $current) }}"><span><x-icon name="plus"/></span>{{ __('Reading') }}</a>
                @endif
                <a href="{{ $url }}" @if ($nav === $key) aria-current="page" @endif><x-icon :name="$icon"/>{{ $label }}</a>
            @endforeach
        </nav>
    @endif
</x-html>
