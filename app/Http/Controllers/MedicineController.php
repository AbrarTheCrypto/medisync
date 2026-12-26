<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\Person;
use App\Support\DosePattern;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** The medicines of one person: add, change and stop. The tablets at home are in StockController. */
class MedicineController extends Controller
{
    /** Common generic names, to save typing. */
    public const NAMES = [
        'Amlodipine 5 mg', 'Atenolol 50 mg', 'Atorvastatin 10 mg', 'Bisoprolol 2.5 mg', 'Calcium 500 mg', 'Clopidogrel 75 mg',
        'Esomeprazole 20 mg', 'Gliclazide 80 mg', 'Hydrochlorothiazide 12.5 mg', 'Linagliptin 5 mg', 'Losartan 50 mg',
        'Metformin 500 mg', 'Olmesartan 20 mg', 'Omeprazole 20 mg', 'Paracetamol 500 mg', 'Ramipril 2.5 mg', 'Rosuvastatin 10 mg',
        'Telmisartan 40 mg', 'Vitamin B complex', 'Vitamin D3',
    ];

    public function index(Person $person)
    {
        return view('medicines.index', [
            'person' => $person,
            'active' => $person->currentMedicines(),
            'stock' => Stock::of($person)->keyBy('medicine.id'),
            'ended' => $person->medicines->filter(fn ($medicine) => $medicine->hasEnded()),
        ]);
    }

    public function create(Person $person)
    {
        return view('medicines.form', [
            'person' => $person,
            'medicine' => new Medicine(['food' => 'any', 'shape' => 'round', 'colour' => 'white']),
        ]);
    }

    public function store(Request $request, Person $person)
    {
        $rhythm = $request->validate([
            'every' => ['required', Rule::in(Medicine::EVERY)],
            'first' => ['exclude_if:every,1', 'required', 'date_format:Y-m-d', 'after_or_equal:today', 'before:+3 months'],
        ]);

        $medicine = new Medicine([...$this->check($request, $person), 'every' => $rhythm['every']]);

        // A dose whose time was less than an hour ago still counts. A weekly medicine starts on the chosen day.
        $medicine->starts_at = $medicine->every > 1 ? $request->date('first') : now()->subHour();
        $medicine->ends_at = $request->filled('days') ? $medicine->starts_at->copy()->addDays($request->integer('days')) : null;
        $person->medicines()->save($medicine);

        return redirect()->route('medicines', $person)
            ->with('done', __(':name added', ['name' => $medicine->name]))
            ->with('undo', route('medicine.destroy', [$person, $medicine]));
    }

    public function edit(Person $person, Medicine $medicine)
    {
        return view('medicines.form', ['person' => $person, 'medicine' => $medicine]);
    }

    public function update(Request $request, Person $person, Medicine $medicine)
    {
        abort_if($medicine->hasEnded(), 404);
        $oldName = $medicine->name;
        $medicine->fill($this->check($request, $person, $medicine));

        if ($request->integer('days') !== (int) $medicine->courseDays()) {
            $medicine->ends_at = $this->endOfCourse($medicine, $request->integer('days'));
        }

        if ($medicine->isDirty(['name', ...Person::SLOTS]) && $medicine->doses()->exists()) {
            $medicine = $this->continueInNewRow($medicine);
        } else {
            $medicine->save();
        }

        // DayPlan knows by the name what was taken today. With another name it has to move along, or the app asks for it again.
        if ($medicine->name !== $oldName) {
            $rows = $person->medicines->where('name', $oldName)->pluck('id');
            $person->doses()->whereIn('medicine_id', $rows)->where('date', today()->toDateString())->update(['medicine_id' => $medicine->id]);
        }

        return redirect()->route('medicines', $person)->with('done', __('Saved'));
    }

    /** When is a course of so many days over? 0 days: never. */
    private function endOfCourse(Medicine $medicine, int $days): ?Carbon
    {
        if ($days === 0) {
            return null;
        }

        $start = $medicine->starts_at->copy();

        // It had no end until now, or it would be over already: then the days begin now and not long ago.
        if ($medicine->ends_at === null || $start->copy()->addDays($days)->isPast()) {
            $start = $start->max(now()->subHour());
        }

        return $start->addDays($days);
    }

    /** The old days keep the old name and dose: the old row stops, and a new row starts now (or on the next day of a weekly medicine). */
    private function continueInNewRow(Medicine $medicine): Medicine
    {
        $start = $medicine->every > 1 ? $medicine->nextDay() : now()->subHour()->max(today());       // never yesterday: that night is over
        $new = $medicine->replicate()->fill(['starts_at' => $start]);
        $new->save();
        $medicine->refresh()->update(['stopped_at' => now()]);

        return $new;
    }

    public function stop(Person $person, Medicine $medicine)
    {
        abort_if($medicine->hasEnded(), 404);
        $medicine->update(['stopped_at' => now()]);

        return redirect()->route('medicines', $person)
            ->with('done', __(':name stopped', ['name' => $medicine->name]))
            ->with('undo', route('medicine.resume', [$person, $medicine]));
    }

    /** The button "Undo" right after a stop. Not when the medicine was added again in the meantime. */
    public function resume(Person $person, Medicine $medicine)
    {
        abort_if(! $medicine->stopped_at?->isToday() || $this->isOnTheList($person, $medicine->name), 404);
        $medicine->update(['stopped_at' => null]);

        return redirect()->route('medicines', $person)->with('done', __(':name is on the list again', ['name' => $medicine->name]));
    }

    /** Removes the medicine and its history. Only for something that was added by mistake. */
    public function destroy(Person $person, Medicine $medicine)
    {
        $medicine->delete();

        return redirect()->route('medicines', $person)->with('done', __(':name removed', ['name' => $medicine->name]));
    }

    /** The form asks here what "1+0+1 after food 7 days" means. */
    public function read(Request $request)
    {
        $dose = DosePattern::read((string) $request->query('text'));

        return response()->json($dose
            ? [...$dose, 'say' => __('Understood: :words', ['words' => DosePattern::inWords($dose)])]
            : ['error' => __('Write it like 1+0+1, or tap the times below.')]);
    }

    private function check(Request $request, Person $person, ?Medicine $self = null): array
    {
        $dose = ['required', 'numeric', 'between:0,10'];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'morning' => $dose, 'noon' => $dose, 'evening' => $dose, 'night' => $dose,
            'food' => ['required', Rule::in(Medicine::FOOD)],
            'shape' => ['required', Rule::in(Medicine::SHAPES)],
            'colour' => ['required', Rule::in(Medicine::COLOURS)],
            'stock' => [$self ? 'exclude' : 'nullable', 'numeric', 'between:0,2000'],         // later it is counted on the stock page
            'days' => ['nullable', 'integer', 'between:1,365'],
        ]);

        if ($data['morning'] + $data['noon'] + $data['evening'] + $data['night'] < 0.25) {
            throw ValidationException::withMessages(['dose' => __('Choose at least one time of day.')]);
        }

        if ($this->isOnTheList($person, $data['name'], except: $self)) {
            throw ValidationException::withMessages(['name' => __(':name is already on the list', ['name' => $data['name']])]);
        }

        unset($data['days']);

        return $data;
    }

    /** The same medicine twice on the list would mean a double dose. */
    private function isOnTheList(Person $person, string $name, ?Medicine $except = null): bool
    {
        return $person->currentMedicines()->contains(fn ($medicine) => ! $medicine->is($except) && mb_strtolower($medicine->name) === mb_strtolower($name));
    }
}
