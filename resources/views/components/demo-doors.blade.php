{{-- Four ways to try the app without an account --}}
<section class="doors" aria-labelledby="h-doors">
    <h2 id="h-doors">{{ __('Just looking? Try it without an account') }}</h2>
    <div class="door-row">
        @foreach (['caregiver' => __('Son'), 'parent' => __('Father'), 'doctor' => __('Doctor'), 'admin' => __('Admin')] as $role => $label)
            <form method="post" action="{{ route('demo', $role) }}">@csrf<button class="btn line slim wide">{{ $label }}</button></form>
        @endforeach
    </div>
</section>
