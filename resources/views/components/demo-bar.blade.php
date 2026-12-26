{{-- In the practice room: change the role with one tap --}}
@if (config('app.demo') && auth()->user()?->demo_room)
    @php $now = strtok(auth()->user()->email, '.'); @endphp
    <div class="demo">
        <span>{{ __('Demo as') }}</span>
        @foreach (['caregiver' => 'Son', 'parent' => 'Father', 'doctor' => 'Doctor', 'admin' => 'Admin'] as $role => $label)
            <form method="post" action="{{ route('demo', $role) }}">@csrf
                <button aria-pressed="{{ $now === $role ? 'true' : 'false' }}">{{ __($label) }}</button>
            </form>
        @endforeach
    </div>
@endif
