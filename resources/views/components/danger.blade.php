{{-- The signs that mean 999 now --}}
@props(['signs', 'first' => false])
<section class="danger {{ $first ? 'first' : '' }}" aria-labelledby="h-danger">
    <h2 id="h-danger">{{ __('Any of these? Call 999 now') }}</h2>
    <ul>@foreach ($signs as $sign)<li>{{ $sign }}</li>@endforeach</ul>
    <a class="btn red" href="tel:999"><x-icon name="phone"/>{{ __('Call 999') }}</a>
</section>
