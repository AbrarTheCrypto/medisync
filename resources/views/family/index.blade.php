@php
    $me = auth()->user();
    $own = $me->can('own', $person);
    $levels = ['manage' => __('See and manage'), 'view' => __('Only see')];
@endphp
<x-app :person="$person" :title="__('Family and permission')" nav="family">
    <div class="page" id="page">
        <x-title :text="__('Who can see this profile')">
            <x-slot:sub>{{ __('The person this profile is about decides. Every change is written down below.') }}</x-slot:sub>
        </x-title>

        @if (session('link'))
            <section class="panel link-card" aria-labelledby="h-link">
                <div data-qr="{{ session('link') }}" class="qr" role="img" aria-label="{{ __('Code to scan') }}"></div>
                <div class="stack tight">
                    <h2 id="h-link">{{ session('kind') === 'owner' ? __('Give this to :name', ['name' => $person->name]) : __('Send this to the helper') }}</h2>
                    <p>{{ __('Scan the code with the other phone, or send the link. It works once, for 24 hours. It is shown only now.') }}</p>
                    <input type="text" readonly value="{{ session('link') }}" aria-label="{{ __('The link') }}">
                    <div class="row wrap">
                        <button class="btn" type="button" data-copy="{{ session('link') }}" data-done="{{ __('Link copied') }}"><x-icon name="copy"/>{{ __('Copy the link') }}</button>
                        <button class="btn line" type="button" data-share="{{ session('link') }}" data-title="{{ config('app.name') }}"><x-icon name="share-2"/>{{ __('Share') }}</button>
                    </div>
                </div>
            </section>
        @endif

        <div class="cols">
            <div class="stack">
                <section aria-labelledby="h-people">
                    <h2 id="h-people" class="hide">{{ __('People with permission') }}</h2>
                    <ul class="lines access">
                        <li>
                            <x-face :person="$person"/>
                            <span class="text"><b>{{ $person->name }}</b><br>
                                <span class="soft small">{{ $person->owner_id ? __('Owner of this profile') : __('Has no account yet. :name looks after the profile.', ['name' => $person->creator->name]) }}</span></span>
                            <x-icon name="{{ $person->owner_id ? 'badge-check' : 'clock' }}"/>
                        </li>
                        @foreach ($person->accesses as $access)
                            <li>
                                <span class="initial" aria-hidden="true"><x-icon name="user-round"/></span>
                                <span class="text"><b>{{ $access->user->name }}</b><br><span class="soft small">{{ $levels[$access->level] }}</span></span>
                                @if ($own)
                                    <div class="row">
                                        <form method="post" action="{{ route('access.change', [$person, $access]) }}">
                                            @csrf @method('patch')
                                            <input type="hidden" name="level" value="{{ $access->level === 'view' ? 'manage' : 'view' }}">
                                            <button class="btn line slim">{{ $access->level === 'view' ? __('Let manage') : __('Let them only see') }}</button>
                                        </form>
                                        <form method="post" action="{{ route('access.remove', [$person, $access]) }}" data-ask="{{ __('Remove the permission of :name?', ['name' => $access->user->name]) }}">
                                            @csrf @method('delete')
                                            <button class="round" aria-label="{{ __('Remove :name', ['name' => $access->user->name]) }}"><x-icon name="x"/></button>
                                        </form>
                                    </div>
                                @elseif ($access->user_id === $me->id)
                                    <form method="post" action="{{ route('family.leave', $person) }}" data-ask="{{ __('Leave this profile? You will not see it any more.') }}">
                                        @csrf @method('delete')
                                        <button class="btn line slim">{{ __('Leave') }}</button>
                                    </form>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>

                @if ($person->is_sample)
                    <p class="note"><x-icon name="info"/><span>{{ __('This is an example that only you can see. In a profile of your own you give permission here with a link.') }}</span></p>
                @elseif ($own && ! $me->isKnown())
                    <x-needs-account>{{ __('Other people can help you here with a link, or take over their own profile.') }}</x-needs-account>
                @elseif ($own)
                    @unless ($person->owner_id)
                        <section class="note">
                            <x-icon name="hand-heart"/>
                            <div class="stack tight">
                                <h2>{{ __('Hand the profile over to :name', ['name' => $person->name]) }}</h2>
                                <p>{{ __('Your help stays, but the decision moves to the right person. They log in with the link and choose who may see or manage.') }}</p>
                                <form method="post" action="{{ route('invite.create', $person) }}">@csrf<input type="hidden" name="kind" value="owner">
                                    <button class="btn"><x-icon name="link"/>{{ __('Make the owner link') }}</button></form>
                            </div>
                        </section>
                    @endunless

                    <section class="panel" aria-labelledby="h-add">
                        <h2 id="h-add">{{ __('Let someone help') }}</h2>
                        <form class="stack tight" method="post" action="{{ route('invite.create', $person) }}">
                            @csrf<input type="hidden" name="kind" value="helper">
                            <div class="choice cards">
                                <label><input type="radio" name="level" value="view" checked><span>{{ __('Only see') }}<small>{{ __('Reads records, medicines and the report. Changes nothing.') }}</small></span></label>
                                <label><input type="radio" name="level" value="manage"><span>{{ __('See and manage') }}<small>{{ __('Also writes readings, marks medicines and asks a doctor.') }}</small></span></label>
                            </div>
                            <button class="btn"><x-icon name="link"/>{{ __('Make a link') }}</button>
                        </form>
                        @if ($waiting->isNotEmpty())
                            <ul class="lines">
                                @foreach ($waiting as $invite)
                                    <li>
                                        <x-icon name="clock"/>
                                        <span class="text">{{ $invite->kind === 'owner' ? __('Owner link') : $levels[$invite->level] }}<br><span class="soft small">{{ __('Works until :time', ['time' => nearDay($invite->expires_at) === __('Today') ? clock($invite->expires_at) : day($invite->expires_at).', '.clock($invite->expires_at)]) }}</span></span>
                                        <form method="post" action="{{ route('invite.cancel', [$person, $invite]) }}">@csrf @method('delete')<button class="btn line slim">{{ __('Cancel') }}</button></form>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @else
                    <p class="note"><x-icon name="lock"/><span>{{ __('Only the owner can change permissions.') }}</span></p>
                @endif
            </div>

            <section aria-labelledby="h-history">
                <h2 id="h-history">{{ __('History') }}</h2>
                <ol class="history">
                    @forelse ($history as $line)
                        <li>
                            <p>{{ __('history.'.$line->action, ['detail' => num($line->detail)]) }}</p>
                            <p class="small soft">{{ $line->user?->name ?? __('someone') }}, {{ nearDay($line->created_at) }} {{ clock($line->created_at) }}</p>
                        </li>
                    @empty
                        <li class="soft">{{ __('No changes yet') }}</li>
                    @endforelse
                </ol>
                @if ($own)
                    <a class="link" href="{{ route('person.edit', $person) }}"><x-icon name="pencil"/>{{ __('Change the profile') }}</a>
                @endif
            </section>
        </div>
    </div>
</x-app>
