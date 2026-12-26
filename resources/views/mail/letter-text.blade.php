{!! $title !!}

@if ($code){!! $code !!}

@endif
{!! $lines[0] !!}

@if ($button){!! $button[0] !!}: {!! $button[1] !!}

@endif
{!! $lines[1] !!}

{!! config('app.name') !!}, {!! route('home') !!}
