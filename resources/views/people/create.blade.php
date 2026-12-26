<x-app :title="__('New profile')">
    <div class="page narrow" id="page">
        <x-title :text="$first ? __('Whose health do you want to look after?') : __('New profile')" :back="$first ? null : route('app')">
            <x-slot:sub>{{ $first ? __('Yourself or someone in the family. More people can be added later.') : __('Make it for them now. Later they can take it over with a link and decide who sees it.') }}</x-slot:sub>
        </x-title>
        <form class="stack" method="post" action="{{ route('person.store') }}" data-own-name="{{ auth()->user()->name }}">
            @csrf
            <x-person-fields short/>
            <button class="btn big wide"><x-icon name="check"/>{{ __('Make the profile') }}</button>
        </form>
    </div>
</x-app>
