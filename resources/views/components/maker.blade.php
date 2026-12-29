{{-- The last line of every page. A page has only one footer, so inside of one it is a plain box: <x-maker tag="div"/> --}}
@props(['tag' => 'footer'])
<{{ $tag }} {{ $attributes->class('maker') }}>
    <a href="https://www.uniquelabs.org" target="_blank" rel="noopener noreferrer">
        {{ __('Made with') }}
        <svg viewBox="0 0 40 40" aria-hidden="true"><path d="M9.5 6.5V21a10.5 10.5 0 0 0 21 0v-3.75"/><circle cx="30" cy="9.6" r="3.35"/></svg>
        <b>Unique Labs</b>
    </a>
</{{ $tag }}>
