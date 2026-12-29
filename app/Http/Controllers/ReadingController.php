<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Models\Reading;
use App\Support\BloodPressure;
use App\Support\FirstAid;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;

/**
 * Blood pressure, sugar, weight and symptoms.
 * The same routes answer with a page, or with JSON when the browser asks for it (Accept: application/json).
 */
class ReadingController extends Controller
{
    public const TYPES = ['bp', 'sugar', 'weight', 'symptom'];

    public const SYMPTOMS = ['Headache', 'Dizzy', 'Weak', 'Fast heartbeat', 'Could not sleep', 'Swollen feet', 'Cough', 'Sick stomach'];

    public function index(Request $request, Person $person)
    {
        $type = $this->type($request);
        $days = in_array($request->query('days'), ['7', '90'], true) ? (int) $request->query('days') : 30;

        $readings = $person->recentReadings($days)->with('author')->where('type', $type)->get();

        if ($request->expectsJson()) {
            return response()->json(['readings' => $readings->map(fn ($reading) => $reading->forApi())]);
        }

        return view('readings.index', [
            'person' => $person,
            'type' => $type,
            'days' => $days,
            'readings' => $readings,
            ...($type === 'bp' ? BloodPressure::summary($person, $readings) : []),
        ]);
    }

    public function create(Request $request, Person $person)
    {
        return view('readings.form', [
            'person' => $person,
            'reading' => new Reading(['type' => $this->type($request)]),
        ]);
    }

    public function store(Request $request, Person $person)
    {
        $type = $request->validate(['type' => ['required', 'in:'.implode(',', self::TYPES)]])['type'];
        $data = $this->check($request, $type);

        $reading = $person->oneAtATime(function () use ($request, $person, $type, $data) {
            $numbers = ['type' => $type, ...Arr::except($data, 'taken_at')];
            $at = $data['taken_at'] ?? null;                 // null is "now", and that is some seconds later when it is sent again
            $sameTime = $person->readings()->where('taken_at', $at ? '=' : '>', $at ?? now()->subMinute());

            return $this->justSaved($sameTime, $numbers)
                ?? $person->readings()->create([...$numbers, 'taken_at' => $at ?? now(), 'added_by' => $request->user()->id]);
        });

        if ($request->expectsJson()) {
            return response()->json(['reading' => $reading->forApi()], 201);
        }

        // "Chest pain" leads straight to the page about a heart attack.
        $topic = $type === 'symptom' ? FirstAid::topicFor($reading->note) : null;

        if ($topic) {
            return redirect()->route('first-aid.show', $topic);
        }

        // Pressure and sugar: say at once what the number means and what to do.
        return in_array($type, ['bp', 'sugar'], true)
            ? redirect()->route('reading.show', [$person, $reading])
            : redirect()->route('records', [$person, 'type' => $type])->with('done', __('Saved'));
    }

    /** What this number means, what to do now, and when to measure again. */
    public function show(Request $request, Person $person, Reading $reading)
    {
        if ($request->expectsJson()) {
            return response()->json(['reading' => $reading->forApi()]);
        }

        abort_unless(in_array($reading->type, ['bp', 'sugar'], true), 404);
        $first = $reading->firstTry();

        return view('readings.show', [
            'person' => $person,
            'reading' => $reading,
            'steps' => $reading->steps(),
            'average' => $first ? BloodPressure::average(collect([$first, $reading])) : null,
        ]);
    }

    public function edit(Person $person, Reading $reading)
    {
        return view('readings.form', ['person' => $person, 'reading' => $reading]);
    }

    /** Correct a typing mistake. */
    public function update(Request $request, Person $person, Reading $reading)
    {
        $data = $this->check($request, $reading->type);
        $reading->update([...$data, 'taken_at' => $data['taken_at'] ?? $reading->taken_at]);

        return $request->expectsJson()
            ? response()->json(['reading' => $reading->forApi()])
            : redirect()->route('records', [$person, 'type' => $reading->type])->with('done', __('Saved'));
    }

    public function destroy(Request $request, Person $person, Reading $reading)
    {
        $reading->delete();

        return $request->expectsJson()
            ? response()->json(['message' => __('Reading removed')])
            : redirect()->route('today', $person)->with('done', __('Reading removed'));
    }

    /** All readings as a table that opens in Excel. */
    public function export(Person $person)
    {
        return response()->streamDownload(function () use ($person) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\u{FEFF}");                      // so that Excel shows Bangla letters
            fputcsv($file, ['Date', 'Time', 'Type', 'Systolic', 'Diastolic', 'Pulse', 'Value', 'Detail', 'Note'], escape: '');

            foreach ($person->readings()->lazy() as $r) {
                // A note that starts with = or + (also the wide ones) could run as a formula in Excel. The ' in front stops that.
                $note = preg_match('/^\s*[=+\-@＝＋－＠]/u', (string) $r->note) ? "'".$r->note : $r->note;

                fputcsv($file, [
                    $r->taken_at->toDateString(), $r->taken_at->format('H:i'), $r->type,
                    $r->systolic, $r->diastolic, $r->pulse, $r->value, $r->context, $note,
                ], escape: '');
            }

            fclose($file);
        }, 'readings-'.$person->id.'-'.today()->toDateString().'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /** ?type=sugar in the address. Without it, or with a strange word, it is about pressure. */
    private function type(Request $request): string
    {
        $type = $request->query('type');

        return in_array($type, self::TYPES, true) ? $type : 'bp';
    }

    /** The rules for each kind of reading. */
    private function check(Request $request, string $type): array
    {
        $rules = match ($type) {
            'bp' => [...BloodPressure::rules(), 'context' => ['nullable', 'in:left,right']],
            'sugar' => ['value' => ['required', 'numeric', 'between:1.1,33.3'], 'context' => ['nullable', 'in:fasting,after,random']],
            'weight' => ['value' => ['required', 'numeric', 'between:2,300']],
            'symptom' => [],
        };

        $data = $request->validate([
            ...$rules,
            'note' => [$type === 'symptom' ? 'required' : 'nullable', 'string', 'max:255'],
            'taken_at' => ['nullable', 'date', 'before_or_equal:'.now()->addMinutes(5)->toDateTimeString(), 'after:2000-01-01'],
        ], $type === 'sugar' ? ['value.between' => __('Sugar is between 1.1 and 33.3, like 6.4. Check the decimal point. If your meter shows mg/dL, divide its number by 18.')] : []);

        if (isset($data['value'])) {
            $data['value'] = round($data['value'], 1);       // MySQL keeps one digit, SQLite would keep them all
        }

        if (isset($data['taken_at'])) {
            $data['taken_at'] = Carbon::parse($data['taken_at'])->setTimezone(config('app.timezone'))->min(now());
        }

        return $data;
    }
}
