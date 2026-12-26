{{-- Page title with a way back --}}
@props(['text', 'back' => null, 'label' => null])
@if ($back)<a class="back" href="{{ $back }}"><x-icon name="arrow-left"/>{{ $label ?? __('Back') }}</a>@endif
<div class="title">
    <div><h1>{{ $text }}</h1>@isset($sub)<p>{{ $sub }}</p>@endisset</div>
    {{ $slot }}
</div>
