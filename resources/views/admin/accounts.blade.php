@php $demo = auth()->user()->demo_room !== null; @endphp
<x-admin :title="__('Who uses the site')">
    <x-slot:sub>{{ __('Names, days and numbers. Health records cannot be opened from here.') }}</x-slot:sub>

    <div class="filters">
        <x-find :value="$search" :label="$demo ? __('Name') : __('Name or whole email')"/>
    </div>

    @if ($accounts->isEmpty())
        <p>{{ __('Nobody found.') }} <a class="link" href="{{ route('admin.accounts') }}">{{ __('Show all') }}</a></p>
    @else
        <div class="scroll"><table class="list">
            <thead><tr>
                <th scope="col">{{ __('Name') }}</th><th scope="col">{{ __('Role') }}</th>@unless ($demo)<th scope="col">{{ __('Email') }}</th>@endunless
                <th scope="col">{{ __('Joined') }}</th><th scope="col">{{ __('Last seen') }}</th><th scope="col" class="n">{{ __('Profiles') }}</th><td></td>
            </tr></thead>
            <tbody>
                @foreach ($accounts as $account)
                    <tr>
                        <th scope="row">{{ $account->name }} @if ($account->blocked_at)<x-tag is="suspended" :text="__('Blocked')"/>@endif</th>
                        <td>{{ $account->role === 'doctor' ? __('Doctor') : __('Family') }}</td>
                        @unless ($demo)<td>{{ $account->maskedEmail() }}</td>@endunless
                        <td data-label="{{ __('Joined') }}">{{ nearDay($account->created_at) }}</td>
                        <td data-label="{{ __('Last seen') }}">{{ $account->seen_on ? nearDay($account->seen_on) : '-' }}</td>
                        <td class="n" data-label="{{ __('Profiles') }}">{{ num($account->profiles) }}</td>
                        <td class="n act">
                            @if ($account->blocked_at)
                                <form method="post" action="{{ route('admin.unblock', $account) }}" data-swap="decision">@csrf @method('delete')<button class="link">{{ __('Open again') }}</button></form>
                            @else
                                <button class="link" type="button" popovertarget="block-{{ $account->id }}">{{ __('Block') }}</button>
                                <div class="menu ask" id="block-{{ $account->id }}" popover>
                                    <h3>{{ __('Block the account of :name?', ['name' => $account->name]) }}</h3>
                                    <form class="stack tight" method="post" action="{{ route('admin.block', $account) }}" data-swap="decision">@csrf
                                        <p>{{ __('Nobody can log in with it any more, and open pages close with the next click. Nothing is deleted.') }}</p>
                                        <input type="text" name="reason" maxlength="255" required aria-label="{{ __('Reason') }}" placeholder="{{ __('Reason. It is kept in the list of decisions.') }}">
                                        <button class="btn red wide">{{ __('Block') }}</button></form>
                                </div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        @if ($accounts->hasPages())
            <nav class="row pages" aria-label="{{ __('More accounts') }}">
                @if ($accounts->previousPageUrl())<a class="btn line slim" href="{{ $accounts->previousPageUrl() }}">{{ __('Newer') }}</a>@endif
                @if ($accounts->nextPageUrl())<a class="btn line slim" href="{{ $accounts->nextPageUrl() }}">{{ __('Older') }}</a>@endif
            </nav>
        @endif
    @endif
</x-admin>
