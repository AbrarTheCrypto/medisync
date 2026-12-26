@php use App\Support\DosePattern; @endphp
<x-app :person="$person" :title="__('Photo of a prescription')" nav="medicines" :focus="$found !== null">
    <div class="page narrow" id="page">
        <x-title :text="$found ? __('Compare with the paper') : __('Photo of a prescription')" :back="route('medicines', $person)" :label="__('Medicines')">
            <x-slot:sub>{{ $found
                ? __('The app can misread. Look at every line before you add it for :name.', ['name' => $person->name])
                : __('The app reads the medicines and puts them on the list of :name. You check them before anything is saved.', ['name' => $person->name]) }}</x-slot:sub>
        </x-title>

        @if (! $found)
            @if ($canRead)
                <form class="scan" method="post" action="{{ route('prescription.read', $person) }}" enctype="multipart/form-data" data-swap="photo">
                    @csrf
                    <label class="snap">
                        <x-icon name="camera"/><b>{{ __('Take or choose a photo') }}</b>
                        <input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required data-photo aria-describedby="photo-help">
                    </label>
                    <p class="reading-now" role="status" hidden data-reading>{{ __('Reading the letters. This takes some seconds.') }}</p>
                    <button class="btn big wide">{{ __('Read the prescription') }}</button>
                </form>
            @endif
            @error('photo')<p class="error-box" role="alert"><x-icon name="circle-alert"/>{{ $message }}</p>@enderror

            <ul class="ticks" id="photo-help">
                <li><x-icon name="sun"/>{{ __('Bright light, the paper flat on a table') }}</li>
                <li><x-icon name="focus"/>{{ __('From straight above, all medicines in the picture') }}</li>
                <li><x-icon name="printer"/>{{ __('Only printed ones. Handwriting can not be read.') }}</li>
                <li><x-icon name="lock"/>{{ __('The photo is read on our own server and deleted at once.') }}</li>
            </ul>

            <form class="try-sample" method="post" action="{{ route('prescription.read', $person) }}" data-swap="photo">
                @csrf <input type="hidden" name="sample" value="1">
                <img src="{{ asset('img/prescription.jpg') }}" width="96" height="136" alt="">
                <div class="stack tight"><p><b>{{ __('No prescription at hand?') }}</b><br><span class="soft">{{ __('Try it with an invented one.') }}</span></p><button class="btn line slim">{{ __('Read the example') }}</button></div>
            </form>
        @else
            <form class="stack" method="post" action="{{ route('prescription.save', $person) }}" data-found="{{ route('dose.read') }}">
                @csrf @method('put')
                @if ($found['isSample'])<details class="more paper"><summary>{{ __('Show the prescription') }}</summary><img src="{{ asset('img/prescription.jpg') }}" alt="{{ __('Show the prescription') }}"></details>@else<details class="more paper" hidden data-my-photo><summary>{{ __('Show the prescription') }}</summary></details>@endif
                @error('medicines')<p class="error-box" role="alert"><x-icon name="circle-alert"/>{{ $message }}</p>@enderror

                <ol class="found">
                    @foreach (array_filter($found['medicines'], fn ($one) => $one['shape']) as $i => $one)
                        @php
                            $isKnown = $known->contains(mb_strtolower($one['name']));
                            $isTicked = old('medicines') === null ? ! $isKnown : old("medicines.$i.add") !== null;
                            $name = old("medicines.$i.name", $one['name']);
                            $text = old("medicines.$i.dose", $one['dose'] ? DosePattern::inShort($one['dose']) : '');
                            $dose = DosePattern::read((string) $text);
                            $wrong = $errors->first("medicines.$i.name") ?: $errors->first("medicines.$i.dose");
                        @endphp
                        <li class="{{ $isTicked ? '' : 'off' }}">
                            <input type="hidden" name="medicines[{{ $i }}][shape]" value="{{ $one['shape'] }}">
                            <label class="check"><input type="checkbox" name="medicines[{{ $i }}][add]" value="1" @checked($isTicked)><span class="hide">{{ __('Add it') }}</span></label>
                            <div class="grow">
                                <label class="field"><span class="label">{{ __('Name on the packet') }}</span><input name="medicines[{{ $i }}][name]" value="{{ $name }}" maxlength="80" autocomplete="off"></label>
                                <label class="field"><span class="label">{{ __('Dose') }}</span><input name="medicines[{{ $i }}][dose]" value="{{ $text }}" maxlength="80" autocomplete="off" placeholder="{{ __('1+0+1 after food 7 days') }}" data-dose-text></label>
                                <p class="say" aria-live="polite">{{ $dose ? __('Understood: :words', ['words' => DosePattern::inWords($dose)]) : __('Write the dose from the paper.') }}</p>
                                @if ($wrong)
                                    <p class="error" role="alert">{{ $wrong }}</p>
                                @elseif ($isKnown)
                                    <p class="hint">{{ __('Already on the list, so it is not ticked.') }}</p>
                                @elseif (! $one['sure'])
                                    <p class="look-twice"><x-icon name="circle-alert"/>{{ __('Not easy to read. Look twice.') }}</p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>

                @if ($others = array_filter($found['medicines'], fn ($one) => ! $one['shape']))
                    <p class="note"><x-icon name="droplets"/><span>{{ __('Not added, because it is not a tablet: :names', ['names' => implode(', ', array_column($others, 'name'))]) }}</span></p>
                @endif

                <button class="btn big wide"><x-icon name="check"/>{{ __('Add the ticked ones') }}</button>
            </form>
            <form method="post" action="{{ route('prescription.forget', $person) }}">@csrf @method('delete')<button class="btn line wide"><x-icon name="camera"/>{{ __('Another photo') }}</button></form>
        @endif
    </div>
</x-app>
