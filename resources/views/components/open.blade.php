{{-- A page for everyone. Family members see it inside their app, all others with the public frame. --}}
@props(['title', 'description' => null, 'nav' => null])
@if (auth()->user()?->role === 'member')
    <x-app :title="$title" :nav="$nav">{{ $slot }}</x-app>
@else
    <x-public :title="$title" :description="$description">{{ $slot }}</x-public>
@endif
