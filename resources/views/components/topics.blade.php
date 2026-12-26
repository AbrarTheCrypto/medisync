{{-- First aid topics as a grid of buttons --}}
@props(['topics'])
<ul class="topics">
    @foreach ($topics as $topic)<li data-find="{{ $topic->search }}"><a href="{{ route('first-aid.show', $topic->slug) }}"><x-icon :name="$topic->icon"/><b>{{ $topic->title }}</b></a></li>@endforeach
</ul>
