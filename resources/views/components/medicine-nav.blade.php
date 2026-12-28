{{-- List, stock and alarms: three pages about the same medicines --}}
@props(['person', 'now'])
<nav class="pick spread" data-glide="medicines" aria-label="{{ __('Medicines') }}">
    @foreach (['medicines' => __('List'), 'stock' => __('Stock'), 'alarms' => __('Alarms')] as $page => $name)
        <a href="{{ route($page, $person) }}" @if ($page === $now) aria-current="page" @endif>{{ $name }}</a>
    @endforeach
</nav>
