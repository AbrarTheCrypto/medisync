{{-- A small portrait: woman or man, older or younger. Easier to tell apart than two letters. --}}
@props(['person', 'job' => null])
@php
    $woman = $person->sex === 'female' || in_array($person->relation, ['Mother', 'Wife', 'Daughter', 'Sister', 'Grandmother']);
    $man = $person->sex === 'male' || in_array($person->relation, ['Father', 'Husband', 'Son', 'Brother', 'Grandfather']);
    $old = ($person->age() ?? 0) >= 50 || in_array($person->relation, ['Father', 'Mother', 'Grandfather', 'Grandmother']);
    $back = ['#ffd9a8', '#cfe3ff', '#d7f0dc', '#ffd3df', '#e2dcff'][$person->id % 5];
    $cloth = $woman ? ($old ? '#a8456b' : '#1a8a7c') : ($old ? '#ffffff' : '#2f6fb5');
@endphp
<svg {{ $attributes->class('face') }} viewBox="0 0 64 64" aria-hidden="true">
    <rect width="64" height="64" fill="{{ $back }}"/>
    @if (! $woman && ! $man)
        <g fill="#46508c"><circle cx="32" cy="26" r="12"/><path d="M8 64c2-15 11-21 24-21s22 6 24 21z"/></g>     {{-- not known yet --}}
    @else
    @if ($woman && $old)
        <path fill="{{ $cloth }}" d="M12 64c-1-20 3-52 20-52s21 32 20 52z"/><path fill="#8d3458" d="M32 12c17 0 21 32 20 52h-6c1-16-1-34-14-34z" opacity=".55"/>
    @elseif ($woman)
        @if ($job)<circle cx="32" cy="9" r="6" fill="#2b2230"/><path fill="#2b2230" d="M18 36c-2-16 2-25 14-25s16 9 14 25z"/>@else<path fill="#2b2230" d="M15 52c-3-22 0-42 17-42s20 20 17 42z"/>@endif<path fill="{{ $cloth }}" d="M8 64c2-12 11-17 24-17s22 5 24 17z"/>
    @else
        <path fill="{{ $cloth }}" stroke="#161b3d" stroke-opacity=".12" d="M8 64c2-13 11-18 24-18s22 5 24 18z"/>
    @endif
    @if ($job === 'doctor')
        <path fill="#ffffff" stroke="#161b3d" stroke-opacity=".14" d="M8 64c2-13 11-18 24-18s22 5 24 18z"/><path fill="{{ $cloth }}" d="M26 46h12l-6 14z"/>
        <path fill="none" stroke="#232c77" stroke-width="2" stroke-linecap="round" d="M22 47q-2 9 3 11M42 47q1 6-2 9"/><circle cx="26" cy="59" r="2.600" fill="#232c77"/>
    @elseif ($job === 'admin')
        <path fill="none" stroke="#ffb627" stroke-width="2" d="M24 47l8 11 8-11"/><rect x="28.500" y="56" width="7" height="8" rx="1.500" fill="#ffffff"/>
    @endif
    <path fill="#a96b48" d="M27 40h10v8q-5 5-10 0z"/><ellipse cx="32" cy="31" rx="11.500" ry="13.500" fill="#c58560"/>
    @if ($woman)
        <path fill="{{ $old ? '#8f8794' : '#2b2230' }}" d="M20 30q0-14 12-14t12 14q-3-8-12-10-7 3-12 10z"/>@if ($old)<path fill="{{ $cloth }}" d="M18 34q-1-20 14-20t14 20q-1-15-14-15T18 34z"/>@endif
    @else
        <path fill="{{ $old ? '#e9e6ec' : '#2b2230' }}" d="M20 29q-2-15 12-15t12 15q-2-6-5-8-8 1-14-1-4 3-5 9z"/>
        @if ($old)<path fill="#e9e6ec" d="M26 37.500q6-3.500 12 0-6 2-12 0z"/>@endif
    @endif
    <circle cx="27.500" cy="31" r="1.500" fill="#2b1a14"/><circle cx="36.500" cy="31" r="1.500" fill="#2b1a14"/>
    @if ($old)<path fill="none" stroke="#3a3450" stroke-width="1.200" d="M23.500 31a4 4 0 1 0 8 0 4 4 0 1 0-8 0M32.500 31a4 4 0 1 0 8 0 4 4 0 1 0-8 0M31.500 30.500q.5-.5 1 0"/>@endif
    <path fill="none" stroke="#7d3f2c" stroke-width="1.500" stroke-linecap="round" d="M28.500 {{ ! $woman && $old ? 40 : 38 }}q3.500 2.500 7 0"/>
    @endif
</svg>
