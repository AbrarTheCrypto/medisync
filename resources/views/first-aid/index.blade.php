<x-open :title="__('First aid and health tips')" :description="__('Stroke, heart attack, drowning, snake bite, burns, fever: what to do at home until help comes, in Bangla and English.')" nav="first-aid">
    <div class="page" id="page">
        <x-title :text="__('First aid and health tips')"><x-slot:sub>{{ __('What to do until the doctor or the ambulance comes.') }}</x-slot:sub></x-title>
        <a class="call-999" href="tel:999"><x-icon name="phone"/><b>{{ num(999) }}</b><span>{{ __('Ambulance, fire, police. Free, day and night.') }}</span></a>
        <label class="search"><x-icon name="search"/><span class="hide">{{ __('Search') }}</span><input type="search" data-search placeholder="{{ __('Search: snake, fever, burn') }}" autocomplete="off"></label>
        @foreach (['now' => __('Minutes count'), 'home' => __('Sudden trouble at home'), 'daily' => __('Every day, to stay well')] as $group => $title)
            @continue(! $groups->has($group))
            <section class="group is-{{ $group }}">
                <h2>{{ $title }}</h2>
                <x-topics :topics="$groups[$group]"/>
            </section>
        @endforeach
        <div class="empty" data-nothing hidden>
            <p>{{ __('Nothing found. Call 16263, the health line of the government. In an emergency call 999.') }}</p>
            <a class="btn" href="tel:16263"><x-icon name="phone"/>{{ num(16263) }}</a>
        </div>
    </div>
</x-open>
