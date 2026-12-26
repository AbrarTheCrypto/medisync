@props(['title' => null, 'description' => null, 'index' => false, 'sky' => false])
@php $errors ??= new Illuminate\Support\ViewErrorBag; @endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" data-size="{{ textSize() }}" @if ($sky) data-minute="{{ now()->hour * 60 + now()->minute }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>{{ $title ? $title.' | '.config('app.name') : config('app.name') }}</title>
    <meta name="description" content="{{ $description ?? __('Blood pressure, medicine times and doctor advice for the whole family, with the permission of the person it is about.') }}">
    @unless ($index)<meta name="robots" content="noindex">@endunless
    @if ($index)
        <link rel="canonical" href="{{ url()->current() }}">
        <meta property="og:title" content="{{ $title ?? config('app.name') }}">
        <meta property="og:description" content="{{ $description }}">
        <meta property="og:image" content="{{ asset('img/share.jpg') }}">
        <meta property="og:type" content="website">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <meta name="theme-color" content="#ffffff" data-light="#ffffff" data-dark="#0f1228">
    <link rel="manifest" href="{{ route('manifest') }}">
    <link rel="icon" href="{{ asset('img/icon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('img/icon-180.png') }}">
    @if (isBangla())
        <link rel="preload" href="{{ asset('fonts/anek-bengali.woff2') }}" as="font" type="font/woff2" crossorigin>
        <link rel="preload" href="{{ asset('fonts/baloo-bengali-700.woff2') }}" as="font" type="font/woff2" crossorigin>
    @endif
    <script src="{{ file_url('js/theme.js') }}"></script>   {{-- before anything is drawn, so the colours never jump --}}
    @if ($sky)<script src="{{ file_url('js/sky.js') }}"></script>@endif
    <link rel="stylesheet" href="{{ file_url('css/app.css') }}">
    <script defer src="{{ file_url('js/remind.js') }}"></script>
    <script defer src="{{ file_url('js/app.js') }}"></script>
</head>
<body {{ $attributes->class(['on-sky' => $sky]) }}>
    <a class="skip" href="#main">{{ __('Go to the page') }}</a>
    {{ $slot }}

    @if (session('done') || $errors->has('limit'))
        <div class="toast {{ $errors->has('limit') ? 'sorry' : '' }}" data-toast>
            <x-icon :name="$errors->has('limit') ? 'circle-alert' : 'circle-check'"/>
            <span>{{ $errors->first('limit') ?: session('done') }}</span>
            @if (session('undo'))
                <form method="post" action="{{ session('undo') }}" data-swap="undo">
                    @csrf @method('delete')
                    <button>{{ __('Undo') }}</button>
                </form>
            @endif
        </div>
    @endif
    <p class="hide" role="status" data-said></p>
</body>
</html>
