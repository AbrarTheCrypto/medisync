{{-- Above the page: for a guest without an account, and on the pages of the invented family in a new account --}}
@props(['person' => null])
@php $guest = auth()->user()->isGuest(); @endphp
@if ($guest || $person?->is_sample)
    @php $what = $guest ? __('You are here without an account.') : __('This is an example.'); @endphp
    <section class="sample" aria-label="{{ $what }}">
        <p>
            <b>{{ $what }}</b>
            {{ $person?->is_sample ? __(':name is invented. Look around and try everything.', ['name' => $person->name]) : __('What you write is deleted after a day.') }}
        </p>
        <div class="row wrap">
            @if ($guest)
                <a class="btn slim" href="{{ route('register') }}">{{ __('Open an account') }}</a>
                @if ($person?->is_sample)<a class="link" href="{{ route('person.create') }}">{{ __('Add my family') }}</a>@endif
            @else
                <a class="btn slim" href="{{ route('person.create') }}">{{ __('Add my family') }}</a>
                <form method="post" action="{{ route('sample.destroy') }}">@csrf @method('delete')<button class="link">{{ __('Remove the example') }}</button></form>
            @endif
        </div>
    </section>
@endif
