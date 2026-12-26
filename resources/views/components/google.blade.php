{{-- "Continue with Google". Only there when both keys are set (config/services.php). as="doctor" opens an account for a doctor. --}}
@props(['as' => null])
@if (config('services.google.id'))
    <a {{ $attributes->class('btn big google') }} href="{{ route('google', array_filter(['as' => $as])) }}"><img src="{{ asset('img/google.png') }}" alt="" width="26" height="26">{{ __('Continue with Google') }}</a>
@endif
