{{-- What the invented doctor says to a pressure or a sugar (SampleDoctors). The card tells that no person wrote it. --}}
@props(['person', 'reading'])
@php $doctor = auth()->user()->demo_room ? null : App\Support\SampleDoctors::of($reading->type === 'bp' ? 'Heart' : 'Diabetes'); @endphp
@if ($doctor)
    <section class="says" aria-labelledby="h-says">
        <x-face :person="App\Support\SampleDoctors::face($doctor)" job="doctor"/>
        <div>
            <h2 id="h-says">{{ $doctor->displayName() }} <span class="tag">{{ __('Example') }}</span></h2>
            <p class="soft small">{{ $doctor->place() }}</p>
            <blockquote>{{ App\Support\SampleDoctors::says($reading) }}</blockquote>
            <p class="soft small">{{ __('An invented doctor. The app writes this answer from the number, no person does.') }}
                @can('manage', $person)<a href="{{ route('checkup.create', [$person, $doctor]) }}">{{ __('Ask a question') }}</a>@endcan</p>
        </div>
    </section>
@endif
