{{-- The profiles this user can open --}}
@props(['people', 'current'])
@foreach ($people as $one)
    <a class="item" href="{{ route('today', $one) }}" @if ($current?->is($one)) aria-current="true" @endif>
        <x-face :person="$one" class="small"/><span>{{ $one->name }}<br><small class="soft">{{ $one->relationTo(auth()->user()) }}</small></span>
    </a>
@endforeach
<a class="item" href="{{ route('person.create') }}"><x-icon name="user-round-plus"/>{{ __('New profile') }}</a>
