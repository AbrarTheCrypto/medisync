<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Reading;
use App\Support\CareScore;
use App\Support\DayPlan;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/** Health profiles: the Today page, a new profile, and changing one. */
class PersonController extends Controller
{
    public const RELATIONS = ['Me', 'Father', 'Mother', 'Husband', 'Wife', 'Son', 'Daughter', 'Brother', 'Sister', 'Grandfather', 'Grandmother', 'Other'];

    public const BLOOD = ['A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'];

    /** One account looks after at most this many profiles, so nobody can fill the database with them. */
    public const MOST = 30;

    /** Open the profile that was used last, or ask for the first one. The icon on the phone starts here. */
    public function home(Request $request, string $page = 'today')
    {
        $request->session()->reflash();                      // the message of the page before is shown on the next one
        $people = $request->user()->family();
        $person = $people->firstWhere('id', $request->session()->get('person')) ?? $people->first();

        if (! $person) {
            return redirect()->route('person.create');
        }

        if ($page === 'log') {
            $page = $request->user()->can('manage', $person) ? 'reading.create' : 'today';       // some may only look, not write
        }

        return redirect()->route($page, $person);
    }

    public function today(Request $request, Person $person)
    {
        $request->session()->put('person', $person->id);

        if ($request->user()->easy && ! $request->boolean('full')) {
            return $this->easy($person);
        }

        $pressures = $person->recentReadings(days: 7)->where('type', 'bp')->get();
        $pressure = $pressures->first() ?? $person->readings()->where('type', 'bp')->first();
        $sugar = $person->readings()->where('type', 'sugar')->first();
        $week = DayPlan::week($person, $pressures);

        return view('people.today', [
            'person' => $person,
            'slots' => $this->openLastNight($person)->merge($week->last()->slots->values()),
            'week' => $week,
            'score' => CareScore::for($person, $week, $pressures),
            'pressure' => $pressure,
            'pressures' => $pressures,
            'sugar' => $sugar,
            'again' => $this->measureAgain($sugar, $pressure),
            'answer' => $person->checkups()->with('doctor.user')->where('status', 'answered')->first(),
            'family' => $this->family($request, $person),
            'buy' => Stock::toBuy($person),
            'steps' => $this->firstSteps($person, $pressure !== null),
        ]);
    }

    /** The easy screen, turned on in the settings: only what is to do now, for somebody who does not read much. */
    private function easy(Person $person)
    {
        $pressure = $person->readings()->where('type', 'bp')->first();
        $sugar = $person->readings()->where('type', 'sugar')->first();
        $day = DayPlan::week($person, collect([$pressure])->filter())->last();
        $slots = $this->openLastNight($person)->merge($day->slots->values());

        return view('people.easy', [
            'person' => $person,
            'day' => $day,
            'open' => $slots->whereIn('state', ['due', 'late'])->sortBy('state'),            // the one of right now comes before a late one
            'next' => $slots->firstWhere('state', 'later') ?? DayPlan::slots($person, today()->addDay())->first(),
            'pressure' => $pressure,
            'again' => $this->measureAgain($sugar, $pressure),
            'contact' => $person->contacts()->first(),
        ]);
    }

    /** A low sugar or a very high pressure is measured again after some minutes. The page counts down to the first one. */
    private function measureAgain(?Reading ...$readings): ?Reading
    {
        return collect($readings)->filter(fn ($reading) => $reading?->measureAgainAt())->sortBy(fn ($reading) => $reading->measureAgainAt())->first();
    }

    /** Shortly after midnight the night medicine of yesterday may still be waiting. */
    private function openLastNight(Person $person): Collection
    {
        return now()->hour < 3 ? DayPlan::slots($person, today()->subDay(), $person->currentMedicines())->whereIn('state', ['due', 'late']) : collect();
    }

    /** What a new profile still needs. The list disappears when everything is done. */
    private function firstSteps(Person $person, bool $measured): Collection
    {
        $steps = collect([
            ['done' => $person->medicines->isNotEmpty(), 'text' => __('Add the medicines'), 'url' => route('medicine.create', $person)],
            ['done' => $measured, 'text' => __('Write the first pressure'), 'url' => route('reading.create', $person)],
            ['done' => $person->contacts()->count() >= 2, 'text' => __('Save two numbers for an emergency'), 'url' => route('emergency', $person)],
        ]);

        return $steps->contains('done', false) ? $steps : collect();
    }

    /** The other profiles this user can see, with their day so far. */
    private function family(Request $request, Person $current): Collection
    {
        return $request->user()->family()->except($current->id)
            ->load(['medicines', 'lastPressure', 'doses' => fn ($q) => $q->where('date', today()->toDateString())])
            ->map(function ($person) {
                $slots = DayPlan::slots($person, today(), $person->medicines, $person->doses);

                return (object) [
                    'person' => $person,
                    'taken' => $slots->sum('taken'),
                    'total' => $slots->sum('total'),
                    'late' => $slots->contains('state', 'late'),
                    'pressure' => $person->lastPressure,
                ];
            });
    }

    public function create(Request $request)
    {
        return view('people.create', ['first' => $request->user()->people()->where('is_sample', false)->doesntExist()]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $form = $request->validate($this->rules());
        $person = $this->justSaved($user->people(), $form) ?? new Person($form);

        if (! $person->exists) {
            // What this account looks after: its own profile, and those it has made for people without an account.
            $mine = Person::where('is_sample', false)
                ->where(fn ($q) => $q->where('owner_id', $user->id)->orWhere(fn ($q) => $q->whereNull('owner_id')->where('created_by', $user->id)));

            if ($mine->count() >= self::MOST) {
                return back()->withInput()->withErrors(['name' => __('That is a lot of profiles already. Remove one before you add another.')]);
            }

            $person->created_by = $user->id;
            $person->owner_id = $person->relation === 'Me' ? $user->id : null;
            $person->save();
            $person->log('profile.created');
        }

        return redirect()->route('today', $person)->with('done', __('Profile ready'));
    }

    public function edit(Person $person)
    {
        return view('people.edit', ['person' => $person]);
    }

    public function update(Request $request, Person $person)
    {
        $person->fill($request->validate([
            ...$this->rules(),
            'target_systolic' => ['required', 'integer', 'between:100,180', 'gt:target_diastolic'],
            'target_diastolic' => ['required', 'integer', 'between:60,110'],
        ]));

        if ($person->isDirty(['target_systolic', 'target_diastolic'])) {
            $person->log('target.changed', $person->target_systolic.'/'.$person->target_diastolic);
        }

        $person->save();

        return redirect()->route('today', $person)->with('done', __('Saved'));
    }

    /** Only the owner can do this, and it removes every reading and medicine of the profile. */
    public function destroy(Request $request, Person $person)
    {
        $request->validate(['name_again' => ['required', Rule::in([$person->name])]], [
            'name_again.in' => __('Type the name exactly as it is written above.'),
        ]);

        $person->delete();

        return redirect()->route('app')->with('done', __('Profile deleted'));
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'relation' => ['required', Rule::in(self::RELATIONS)],
            'birth_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'sex' => ['nullable', 'in:female,male,other'],
            'blood_group' => ['nullable', Rule::in(self::BLOOD)],
            'conditions' => ['nullable', 'string', 'max:255'],
            'allergies' => ['nullable', 'string', 'max:255'],
        ];
    }
}
