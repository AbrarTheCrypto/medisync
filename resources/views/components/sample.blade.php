{{-- On the pages of the invented family in a new account --}}
@props(['person' => null])
@if ($person?->is_sample)
    <div class="sample">
        <p><b>{{ __('This is an example.') }}</b> {{ __(':name is invented. Look around and try everything.', ['name' => $person->name]) }}</p>
        <div class="row wrap">
            <a class="btn slim" href="{{ route('person.create') }}">{{ __('Add my family') }}</a>
            <form method="post" action="{{ route('sample.destroy') }}">@csrf @method('delete')<button class="link">{{ __('Remove the example') }}</button></form>
        </div>
    </div>
@endif
