{{-- A label, an input, a hint and the error right below it --}}
@props(['name', 'label', 'hint' => null, 'type' => 'text', 'value' => null, 'optional' => false])
@php
    $id = 'f-'.$name;
    $wrong = $errors->has($name);
    $typed = old($name, $value);
    $typed = $attributes->has('inputmode') || $type === 'tel' ? num($typed) : $typed;     // only numbers, never an email
@endphp
<div class="field">
    <label for="{{ $id }}">{{ $label }} @if ($optional)<span class="soft small">{{ __('(optional)') }}</span>@endif</label>
    @if ($slot->isEmpty())
        <input {{ $attributes }} type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" @if ($type !== 'password') value="{{ $typed }}" @endif
            @if ($wrong) aria-invalid="true" @endif @if ($wrong || $hint) aria-describedby="{{ $id }}-help" @endif>
    @else
        {{ $slot }}
    @endif
    @if ($wrong)
        <p class="error" id="{{ $id }}-help">{{ num($errors->first($name)) }}</p>
    @elseif ($hint)
        <p class="hint" id="{{ $id }}-help">{{ $hint }}</p>
    @endif
</div>
