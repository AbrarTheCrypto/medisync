{{-- Language, light or dark, and bigger letters. On the log in page with words, elsewhere as three small buttons. The settings page has them all. --}}
@props(['round' => false])
@php $class = $round ? 'round' : 'item'; $word = $round ? 'hide' : ''; @endphp
<form method="post" action="{{ route('language', isBangla() ? 'en' : 'bn') }}">@csrf
    <button class="{{ $class }}" lang="{{ isBangla() ? 'en' : 'bn' }}" title="{{ isBangla() ? 'English' : 'বাংলা' }}"><x-icon name="languages"/><span class="{{ $word }}">{{ isBangla() ? 'English' : 'বাংলা' }}</span></button>
</form>
<button class="{{ $class }}" type="button" data-theme-toggle aria-pressed="false" title="{{ __('Dark mode') }}"><x-icon name="moon"/><span class="{{ $word }}">{{ __('Dark mode') }}</span></button>
<button class="{{ $class }}" type="button" data-size-toggle aria-pressed="{{ textSize() ? 'true' : 'false' }}" title="{{ __('Bigger letters') }}"><x-icon name="a-large-small"/><span class="{{ $word }}">{{ __('Bigger letters') }}</span></button>
