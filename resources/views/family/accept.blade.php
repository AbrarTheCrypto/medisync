@php $owner = $invite->kind === 'owner'; @endphp
<x-app :title="__('An invitation')">
    <div class="page narrow" id="page">
        <div class="invite">
            <x-face :person="$person" class="big"/>
            <h1>{{ $owner ? __('Is this your profile, :name?', ['name' => $person->name]) : __('Help with the profile of :name', ['name' => $person->name]) }}</h1>
            <p class="soft">{{ $owner
                ? __(':maker made this profile for you and looked after it so far. Say yes and it belongs to you.', ['maker' => $invite->creator->name])
                : __(':maker invites you. You will be able to: :level.', ['maker' => $invite->creator->name, 'level' => $invite->level === 'view' ? __('Only see') : __('See and manage')]) }}</p>
        </div>

        @if ($ownLink)
            <p class="note asks"><x-icon name="smartphone"/><span>{{ __('You made this link. Send it to :name and open it on that phone, with the account of :name.', ['name' => $person->name]) }}</span></p>
            <a class="btn big wide" href="{{ route('family', $person) }}">{{ __('Back') }}</a>
        @elseif ($already && ! $owner)
            <p class="note asks"><x-icon name="info"/><span>{{ __('You can already open this profile.') }}</span></p>
            <a class="btn big wide" href="{{ route('today', $person) }}">{{ __('Open the profile') }}</a>
        @else
            <form class="stack" method="post" action="{{ route('invite.accept', $token) }}">
                @csrf
                @if ($owner)
                    @foreach ($helpers as $helper)
                        <fieldset class="panel">
                            <legend class="hide">{{ $helper->name }}</legend>
                            <h2>{{ __('What may :name do?', ['name' => $helper->name]) }}</h2>
                            <div class="choice cards">
                                <label><input type="radio" name="level[{{ $helper->id }}]" value="manage" required><span>{{ __('See and manage') }}<small>{{ __('Also writes readings, marks medicines and asks a doctor.') }}</small></span></label>
                                <label><input type="radio" name="level[{{ $helper->id }}]" value="view"><span>{{ __('Only see') }}<small>{{ __('Reads records, medicines and the report. Changes nothing.') }}</small></span></label>
                                <label><input type="radio" name="level[{{ $helper->id }}]" value="none"><span>{{ __('Nothing') }}<small>{{ __('Can not open the profile any more.') }}</small></span></label>
                            </div>
                        </fieldset>
                    @endforeach
                    <p class="note"><x-icon name="shield-check"/><span>{{ __('You can change this at any time. Nobody else can change it for you.') }}</span></p>
                @endif
                <button class="btn big wide"><x-icon name="check"/>{{ $owner ? __('Yes, this is me') : __('Yes, I will help') }}</button>
                <a class="btn line wide" href="{{ route('app') }}">{{ __('Not now') }}</a>
            </form>
        @endif
    </div>
</x-app>
