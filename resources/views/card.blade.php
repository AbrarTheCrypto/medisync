{{-- Public. Opened by scanning the code. Shows only what helps in an emergency. --}}
<x-html :title="__('Emergency card')">
    <main id="main" class="ecard">
        <header>
            <p>{{ __('Emergency card') }}</p>
            <h1>{{ $person->name }}</h1>
            <p>{{ $person->about() }}</p>
            <div class="blood"><small>{{ __('Blood') }}</small><b>{{ $person->blood_group ?? '?' }}</b></div>
        </header>
        <a class="btn red big wide" href="tel:999"><x-icon name="phone"/>{{ __('Call 999') }}</a>
        <section><h2>{{ __('Allergies') }}</h2><p class="{{ $person->allergies ? 'bad strong' : '' }}">{{ $person->allergies ?? __('None written') }}</p></section>
        <section><h2>{{ __('Health problems') }}</h2><p>{{ $person->conditions ?? __('None written') }}</p></section>
        <section>
            <h2>{{ __('Medicines') }}</h2>
            <ul>@forelse ($medicines as $medicine)<li>{{ $medicine->name }} <b class="num">{{ $medicine->dose() }}</b></li>@empty<li>{{ __('None written') }}</li>@endforelse</ul>
        </section>
        <section>
            <h2>{{ __('Family') }}</h2>
            @foreach ($person->contacts as $contact)
                <a class="btn line wide" href="tel:{{ preg_replace('/[^+0-9]/', '', $contact->phone) }}"><x-icon name="phone"/>{{ $contact->name }}, {{ num($contact->phone) }}</a>
            @endforeach
        </section>
        <p class="small soft">{{ __('Shown because :name turned this card on. Made with :app.', ['name' => $person->name, 'app' => config('app.name')]) }}</p>
    </main>
</x-html>
