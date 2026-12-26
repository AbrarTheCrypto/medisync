{{-- The frame of the four admin pages. Each page answers one question. --}}
@props(['title'])
<x-staff :title="$title">
    <div class="page wide" id="page">
        <div class="filters">
            <nav class="pick" aria-label="{{ __('Admin') }}">
                @foreach (['admin' => __('Decisions'), 'admin.doctors' => __('Doctors'), 'admin.accounts' => __('Accounts'), 'admin.system' => __('System')] as $page => $name)
                    <a href="{{ route($page) }}" @if (request()->routeIs($page)) aria-current="page" @endif>{{ $name }}</a>
                @endforeach
            </nav>
        </div>
        <x-title :text="$title">
            @isset($sub)
                <x-slot:sub>{{ $sub }}</x-slot:sub>
            @endisset
        </x-title>
        {{ $slot }}
    </div>
</x-staff>
