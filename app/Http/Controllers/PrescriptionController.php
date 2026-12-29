<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Person;
use App\Support\DosePattern;
use App\Support\Photo;
use App\Support\Prescription;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * A photo of a printed prescription becomes a list of medicines. The family compares the list with the paper,
 * and only then it goes into the profile. The photo itself is never kept.
 */
class PrescriptionController extends Controller
{
    /** First the page for the photo. After reading, the list that was found (it waits in the session). */
    public function show(Request $request, Person $person)
    {
        $found = $request->session()->get('prescription');

        return view('medicines.prescription', [
            'person' => $person,
            'found' => ($found['person'] ?? null) === $person->id ? $found : null,
            'known' => $person->currentMedicines()->pluck('name')->map(fn ($name) => mb_strtolower($name)),
            'canRead' => Prescription::canRead(),
        ]);
    }

    public function read(Request $request, Person $person)
    {
        $isSample = $request->boolean('sample');

        $request->validate([
            'photo' => [Rule::excludeIf($isSample), 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192', 'dimensions:max_width=5000,max_height=5000'],
        ]);

        $medicines = $isSample ? Prescription::sample() : $this->look($request);

        if ($medicines === []) {
            throw ValidationException::withMessages(['photo' => __('No medicine found. Take the photo again from straight above, in bright light. Handwriting can not be read.')]);
        }

        $request->session()->put('prescription', ['person' => $person->id, 'isSample' => $isSample, 'medicines' => $medicines]);

        return redirect()->route('prescription', $person);
    }

    private function look(Request $request): array
    {
        try {
            // One photo after the other, because each one needs a lot of memory and a whole processor for some seconds.
            return Cache::lock('prescription', 100)->block(8, fn () => Prescription::read(Photo::redraw($request->file('photo'), 'photo', 2200)));
        } catch (ValidationException $problem) {
            throw $problem;
        } catch (LockTimeoutException) {
            $sorry = __('Other photos are being read right now. Try again in a minute.');
        } catch (Throwable $problem) {
            report($problem);
            $sorry = __('This photo could not be read. Try again, or write the medicines yourself.');
        }

        throw ValidationException::withMessages(['photo' => $sorry]);
    }

    /** The ticked ones go into the profile, one after the other, in the order of the paper. */
    public function save(Request $request, Person $person)
    {
        $names = $person->currentMedicines()->pluck('name')->map(fn ($name) => mb_strtolower($name))->all();
        $ticked = 'exclude_without:medicines.*.add';

        if ($this->sentAgain($request, $names)) {
            return redirect()->route('medicines', $person)->with('done', __('Saved'));
        }

        $request->validate([
            'medicines' => ['required', 'array', 'max:40'],
            'medicines.*' => ['array'],
            'medicines.*.name' => [$ticked, 'required', 'string', 'max:80', function ($field, $name, $fail) use (&$names) {
                in_array(mb_strtolower($name), $names, true)
                    ? $fail(__(':name is already on the list', ['name' => $name]))
                    : $names[] = mb_strtolower($name);
            }],
            'medicines.*.dose' => [$ticked, 'required', 'string', 'max:80', function ($field, $text, $fail) {
                DosePattern::read($text) ?? $fail(__('Write it like 1+0+1 after food 7 days.'));
            }],
            'medicines.*.shape' => [$ticked, 'required', Rule::in(Medicine::SHAPES)],
        ]);

        $medicines = array_filter($request->input('medicines'), fn ($row) => isset($row['add']));

        if ($medicines === []) {
            throw ValidationException::withMessages(['medicines' => __('Tick at least one medicine.')]);
        }

        $person->oneAtATime(function () use ($person, $medicines) {
            foreach ($medicines as $row) {
                ['days' => $days] = $dose = DosePattern::read($row['dose']);
                $start = now()->subHour();                   // a dose whose time was less than an hour ago still counts

                $person->medicines()->create([
                    ...Arr::except($dose, 'days'), 'name' => $row['name'], 'shape' => $row['shape'], 'colour' => 'white',
                    'starts_at' => $start, 'ends_at' => $days ? $start->copy()->addDays($days) : null,
                ]);
            }
        });

        $request->session()->forget('prescription');

        return redirect()->route('medicines', $person)
            ->with('done', trans_choice('[1,1] :count medicine added|[2,*] :count medicines added', count($medicines), ['count' => num(count($medicines))]));
    }

    /** The answer got lost on a slow line and somebody presses again: the photo is done, and every ticked name is already on the list. */
    private function sentAgain(Request $request, array $names): bool
    {
        $rows = collect($request->input('medicines'))->filter(fn ($row) => is_array($row) && isset($row['add']));

        return ! $request->session()->has('prescription') && $rows->isNotEmpty()
            && $rows->every(fn ($row) => is_string($row['name'] ?? null) && in_array(mb_strtolower($row['name']), $names, true));
    }

    /** "Another photo" */
    public function forget(Request $request, Person $person)
    {
        $request->session()->forget('prescription');

        return redirect()->route('prescription', $person);
    }
}
