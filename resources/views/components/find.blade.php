{{-- A search box that needs no JavaScript: the text goes into the address of the page --}}
@props(['value', 'label', 'keep' => []])
<form class="row" method="get" role="search">
    @foreach (array_filter($keep) as $name => $kept)<input type="hidden" name="{{ $name }}" value="{{ $kept }}">@endforeach
    <label class="search grow"><x-icon name="search"/><span class="hide">{{ $label }}</span><input type="search" name="search" value="{{ $value }}" placeholder="{{ $label }}"></label>
    <button class="btn line">{{ __('Search') }}</button>
</form>
