@php $names = ['' => __('All'), 'verified' => __('Verified'), 'pending' => __('Waiting'), 'rejected' => __('Sent back'), 'suspended' => __('Suspended')]; @endphp
<x-admin :title="__('Doctors and their answers')">
    <div class="filters">
        <nav class="pick" aria-label="{{ __('Status') }}">
            @foreach ($names as $key => $name)
                <a href="{{ route('admin.doctors', array_filter(['status' => $key, 'search' => $search])) }}" @if ($key === (string) $status) aria-current="page" @endif>{{ $name }} {{ num($key ? $counts[$key] ?? 0 : $counts->sum()) }}</a>
            @endforeach
        </nav>
        <x-find :value="$search" :label="__('Name or BMDC number')" :keep="['status' => $status]"/>
    </div>

    @if ($rows->isEmpty())
        <p>{{ __('Nobody found.') }} <a class="link" href="{{ route('admin.doctors') }}">{{ __('Show all') }}</a></p>
    @else
        <div class="scroll"><table class="list">
            <thead><tr>
                <th scope="col">{{ __('Doctor') }}</th><th scope="col">{{ __('Kind and district') }}</th><th scope="col">{{ __('Status') }}</th>
                <th scope="col" class="n">{{ __('Score') }}</th><th scope="col" class="n">{{ __('Questions') }}</th><th scope="col" class="n">{{ __('Answered') }}</th>
                <th scope="col" class="n">{{ __('Half of the answers') }}</th><th scope="col" class="n">{{ __('Complaints that were right') }}</th><td></td>
            </tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        <th scope="row">{{ $row->doctor->displayName() }} @if ($row->doctor->isSample())<span class="tag">{{ __('Example') }}</span>@endif<br><span class="small soft">{{ __('BMDC :no', ['no' => $row->doctor->bmdc_no]) }}</span></th>
                        <td>{{ $row->doctor->place(hospital: false) }}</td>
                        <td>
                            <x-tag :is="$row->doctor->status" :text="$names[$row->doctor->status]"/>
                            @if ($row->doctor->user->blocked_at)<x-tag is="suspended" :text="__('Blocked')"/>@endif
                            @if ($row->doctor->admin_note)<p class="small soft">{{ $row->doctor->admin_note }}</p>@endif
                        </td>
                        <td class="n" data-label="{{ __('Score') }}">{{ $row->score === null ? __('New') : num($row->score) }}</td>
                        <td class="n" data-label="{{ __('Questions') }}">{{ num($row->facts->asked) }}</td>
                        <td class="n" data-label="{{ __('Answered') }}">{{ num($row->facts->answered) }}</td>
                        <td class="n" data-label="{{ __('Half of the answers') }}">{{ $row->facts->hours === null ? '-' : __('in :n hours', ['n' => num((int) ceil($row->facts->hours))]) }}</td>
                        <td class="n" data-label="{{ __('Complaints that were right') }}">{{ num($row->facts->upheld) }}</td>
                        <td class="n act">
                            @if ($row->doctor->status === 'pending')
                                <a class="link" href="{{ route('admin') }}">{{ __('Check') }}</a>
                            @elseif ($row->doctor->status === 'verified')
                                <button class="link" type="button" popovertarget="stop-{{ $row->doctor->id }}">{{ __('Suspend') }}</button>
                                <div class="menu ask" id="stop-{{ $row->doctor->id }}" popover>
                                    <h3>{{ __('Suspend :name?', ['name' => $row->doctor->displayName()]) }}</h3>
                                    <form class="stack tight" method="post" action="{{ route('admin.decide', $row->doctor) }}" data-swap="decision">@csrf<input type="hidden" name="status" value="suspended">
                                        <p>{{ __('Families can not ask this doctor any more, and open reports close at once.') }}</p>
                                        <input type="text" name="admin_note" maxlength="255" required aria-label="{{ __('Reason') }}" placeholder="{{ __('Reason. The doctor reads this.') }}">
                                        <button class="btn red wide">{{ __('Suspend') }}</button></form>
                                </div>
                            @elseif ($row->doctor->status === 'suspended')
                                <form method="post" action="{{ route('admin.decide', $row->doctor) }}" data-swap="decision">@csrf<input type="hidden" name="status" value="verified"><button class="link">{{ __('Bring back') }}</button></form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
        <a class="link" href="{{ route('rules') }}#doctor">{{ __('How is the score counted?') }}</a>
    @endif
</x-admin>
