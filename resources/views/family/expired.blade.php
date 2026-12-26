<x-app :title="__('This link has ended')">
    <div class="page narrow">
        <div class="empty">
            <x-ring :parts="['missed', 'missed', 'missed', 'missed']"/>
            <h1>{{ __('This link has ended') }}</h1>
            <p>{{ __('A link works once and for 24 hours. Ask your family for a new one.') }}</p>
            <a class="btn" href="{{ route('app') }}">{{ __('Go to my profiles') }}</a>
        </div>
    </div>
</x-app>
