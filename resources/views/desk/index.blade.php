<x-staff :title="__('Doctor\'s desk')">
    <div class="page" id="page">
        @if (! $doctor || in_array($doctor->status, ['pending', 'rejected']))
            <div class="narrow">
                <x-title :text="$doctor ? __('Your papers') : __('Show that you are a doctor')">
                    <x-slot:sub>{{ __('Families can ask you only after an admin has compared your certificate with the BMDC register.') }}</x-slot:sub>
                    @if ($doctor)<x-tag :is="$doctor->status"/>@endif
                </x-title>
                @if ($doctor?->status === 'pending')
                    <p class="note"><x-icon name="clock"/><span>{{ __('An admin is checking your papers. You can still correct them below.') }}</span></p>
                @elseif ($doctor?->admin_note)
                    <p class="note bad"><x-icon name="undo-2"/><span><b>{{ __('The admin wrote:') }}</b> {{ $doctor->admin_note }}</span></p>
                @endif
                <form class="stack papers" method="post" action="{{ route('desk.papers') }}" enctype="multipart/form-data">
                    @csrf
                    <x-field name="bmdc_no" :label="__('BMDC number')" :value="$doctor?->bmdc_no" maxlength="20" required/>
                    <x-field name="specialty" :label="__('Kind of doctor')">
                        <select id="f-specialty" name="specialty" required>@foreach (App\Models\Doctor::SPECIALTIES as $kind)<option value="{{ $kind }}" @selected(old('specialty', $doctor?->specialty) === $kind)>{{ __($kind) }}</option>@endforeach</select>
                    </x-field>
                    <div class="two">
                        <x-field name="hospital" :label="__('Hospital or chamber')" :value="$doctor?->hospital" maxlength="120" required/>
                        <x-field name="district" :label="__('District')" :value="$doctor?->district" maxlength="40" required/>
                    </div>
                    <x-field name="certificate" :label="__('Photo of the certificate')" :hint="$doctor ? __('Choose a file only to replace the old one') : __('JPG or PNG, up to 4 MB. Only the admin can open it.')">
                        <input type="file" id="f-certificate" name="certificate" accept="image/jpeg,image/png,image/webp" aria-describedby="f-certificate-help" @unless ($doctor) required @endunless>
                    </x-field>
                    <button class="btn big wide"><x-icon name="send"/>{{ $doctor ? __('Send again') : __('Send to the admin') }}</button>
                </form>
            </div>
        @elseif ($doctor->status === 'suspended')
            <div class="empty"><x-icon name="lock"/><h1>{{ __('This account is suspended') }}</h1><p>{{ $doctor->admin_note }}</p></div>
        @else
            <x-title :text="__('Questions for you')">
                <x-slot:sub>{{ $doctor->displayName() }}, {{ __($doctor->specialty) }}, {{ $doctor->hospital }}</x-slot:sub>
                <div class="row"><x-trust :score="$score"/><a class="link" href="{{ route('rules') }}#doctor">{{ __('How is it counted?') }}</a></div>
            </x-title>
            <div class="cols">
                <section aria-labelledby="h-wait">
                    <h2 id="h-wait">{{ __('Waiting for an answer') }} <span class="soft">{{ num($waiting->count()) }}</span></h2>
                    <ul class="lines">
                        @forelse ($waiting as $checkup)
                            <li>
                                <x-face :person="$checkup->person"/>
                                <a class="text" href="{{ route('desk.show', $checkup) }}"><b>{{ $checkup->person->name }}</b>@if ($checkup->person->age())<span class="soft">, {{ num($checkup->person->age()) }}</span>@endif<br>{{ Str::limit($checkup->question, 90) }}<br><span class="small soft">{{ num($checkup->created_at->diffForHumans()) }}</span></a>
                                @if ($checkup->created_at->lt(now()->subDay()))<x-tag is="late" :text="__('More than a day')"/>@endif
                                <x-icon name="chevron-right"/>
                            </li>
                        @empty
                            <li class="empty">@include('doodles.rest')<p>{{ __('Nobody is waiting. Good work.') }}</p></li>
                        @endforelse
                    </ul>
                </section>
                <section aria-labelledby="h-done">
                    <h2 id="h-done">{{ __('Answered') }}</h2>
                    <ul class="lines">
                        @forelse ($answered as $checkup)
                            <li><x-face :person="$checkup->person" class="small"/><a class="text" href="{{ route('desk.show', $checkup) }}"><b>{{ $checkup->person->name }}</b><br><span class="small soft">{{ nearDay($checkup->answered_at) }}</span></a><x-icon name="chevron-right"/></li>
                        @empty
                            <li class="soft">{{ __('Nothing yet') }}</li>
                        @endforelse
                    </ul>
                    <p class="small soft">{{ __('A report disappears here when the family closes the question.') }}</p>
                </section>
            </div>
        @endif
    </div>
</x-staff>
