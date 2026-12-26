<?php

namespace App\Http\Controllers;

use App\Models\Dose;
use App\Models\Person;
use App\Support\DayPlan;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** "I took it" and "undo", for one medicine or for everything at one time of day. */
class DoseController extends Controller
{
    public function store(Request $request, Person $person)
    {
        $marked = $person->oneAtATime(function () use ($request, $person) {
            [$slot, $items] = $this->find($request, $person);
            $marked = [];

            foreach ($items->whereNull('dose') as $item) {
                $medicine = $item->medicine;
                $used = $medicine->stock === null ? 0 : min($item->units, $medicine->stock);

                Dose::create([
                    'medicine_id' => $medicine->id, 'person_id' => $person->id, 'marked_by' => $request->user()->id,
                    'date' => $slot->at->toDateString(), 'slot' => $slot->slot, 'used' => $used,
                ]);

                if ($used > 0) {
                    $medicine->decrement('stock', $used);     // the tablets at home get less
                }

                $marked[] = $medicine->id;
            }

            return $marked;
        });

        // "Undo" takes back only what this tap has marked.
        return back()->with('done', __('Marked as taken'))
            ->with('undo', $marked ? route('dose.destroy', [$person, ...$request->only('slot', 'date'), 'medicine' => implode(',', $marked)]) : null);
    }

    public function destroy(Request $request, Person $person)
    {
        $person->oneAtATime(function () use ($request, $person) {
            [, $items] = $this->find($request, $person);

            foreach ($items->whereNotNull('dose') as $item) {
                // After a change of the dose the medicine goes on in a new row. Then the tablets go back to that one.
                $medicine = $person->currentMedicines()->firstWhere('name', $item->medicine->name) ?? $item->medicine;

                if ($medicine->stock !== null) {
                    $medicine->increment('stock', $item->dose->used);
                }

                $item->dose->delete();
            }
        });

        return back()->with('done', __('Taken back'));
    }

    /** The time of day and the medicines this request is about. Only today and yesterday can be changed. */
    private function find(Request $request, Person $person): array
    {
        $data = $request->validate([
            'slot' => ['required', 'in:'.implode(',', Person::SLOTS)],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:yesterday', 'before_or_equal:today'],
            'medicine' => ['nullable', 'regex:/^\d+(,\d+)*$/'],           // one or more, nothing means all
        ]);

        $slot = DayPlan::slots($person, Carbon::parse($data['date']))->firstWhere('slot', $data['slot']) ?? abort(404);
        $items = isset($data['medicine']) ? $slot->items->whereIn('medicine.id', explode(',', $data['medicine'])) : $slot->items;
        abort_if($items->isEmpty(), 404);

        return [$slot, $items];
    }
}
