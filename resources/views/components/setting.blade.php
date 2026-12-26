{{-- One line of the settings page: what it is about, and one button for every choice --}}
@props(['label'])
<div {{ $attributes->class('setting') }}>
    <b>{{ $label }}</b>
    <div class="pick" role="group" aria-label="{{ $label }}">{{ $slot }}</div>
    {{ $below ?? '' }}
</div>
