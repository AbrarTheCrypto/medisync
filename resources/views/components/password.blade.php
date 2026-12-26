@props(['name' => 'password', 'label', 'hint' => null, 'autocomplete' => 'current-password'])
<div class="field">
    <label for="f-{{ $name }}">{{ $label }}</label>
    <div class="secret">
        <input id="f-{{ $name }}" type="password" name="{{ $name }}" autocomplete="{{ $autocomplete }}" required @error($name) aria-invalid="true" @enderror @if ($hint || $errors->has($name)) aria-describedby="f-{{ $name }}-help" @endif>
        <button class="round" type="button" data-peek aria-pressed="false" aria-label="{{ __('Show the password') }}"><x-icon name="eye"/></button>
    </div>
    @error($name)<p class="error" id="f-{{ $name }}-help">{{ num($message) }}</p>@else @if ($hint)<p class="hint" id="f-{{ $name }}-help">{{ $hint }}</p>@endif @enderror
</div>
