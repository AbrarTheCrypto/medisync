<?php

namespace App\Support;

use App\Models\Person;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * What a person has to take on one day, grouped by time of day.
 * The Today page, the rings, the score and the report all read from here.
 */
class DayPlan
{
    /** Minutes before and after the set time in which a dose is "due". */
    private const EARLY = 45;

    private const LATE = 60;

    /** A night dose can still be marked for a while after midnight. */
    private const OPEN = 180;

    /**
     * Returns one entry per time of day that has medicines:
     * slot, at, items (medicine, units, dose), taken, total, state (done, due, late, later, missed)
     */
    public static function slots(Person $person, Carbon $day, ?Collection $medicines = null, ?Collection $doses = null): Collection
    {
        $medicines ??= $person->medicines;
        $doses ??= $person->doses()->where('date', $day->toDateString())->with('marker')->get();
        $marked = $doses->keyBy(fn ($dose) => $dose->medicine_id.$dose->slot);

        return collect(Person::SLOTS)->map(function ($slot) use ($person, $day, $medicines, $marked) {
            $at = $day->copy()->setTimeFromTimeString($person->timeOf($slot));

            // A dose that was taken always counts, also when the medicine was stopped later that day.
            $items = $medicines
                ->filter(fn ($medicine) => $medicine->isPlanned($at, $slot) || $marked->has($medicine->id.$slot))
                ->map(fn ($medicine) => (object) [
                    'medicine' => $medicine,
                    'units' => $medicine->{$slot},
                    'dose' => $marked->get($medicine->id.$slot),
                ]);

            // After a change of the dose the same medicine is on two rows. What was taken on one is not asked on the other.
            $done = $items->whereNotNull('dose')->pluck('medicine.name');
            $items = $items->reject(fn ($item) => ! $item->dose && $done->contains($item->medicine->name))->values();

            $taken = $items->whereNotNull('dose')->count();

            return (object) [
                'slot' => $slot,
                'at' => $at,
                'items' => $items,
                'taken' => $taken,
                'total' => $items->count(),
                'state' => self::state($at, $taken, $items->count()),
            ];
        })->filter(fn ($slot) => $slot->total > 0)->values();
    }

    private static function state(Carbon $at, int $taken, int $total): string
    {
        $minutes = $at->diffInMinutes(now(), false);           // above 0 when the time has passed

        return match (true) {
            $taken === $total => 'done',
            ! $at->isToday() && $minutes > self::OPEN => 'missed',
            $minutes > self::LATE => 'late',
            $minutes >= -self::EARLY => 'due',
            default => 'later',
        };
    }

    /** The last seven days, oldest first, for the rings and the care score. $pressures are the readings of these days. */
    public static function week(Person $person, Collection $pressures): Collection
    {
        $first = today()->subDays(6);
        $medicines = $person->medicines;
        $doses = $person->doses()->where('date', '>=', $first->toDateString())->with('marker')->get()
            ->groupBy(fn ($dose) => $dose->date->toDateString());
        $bpDays = $pressures->map(fn ($reading) => $reading->taken_at->toDateString())->unique();

        return collect(range(0, 6))->map(function ($i) use ($person, $first, $medicines, $doses, $bpDays) {
            $day = $first->copy()->addDays($i);
            $slots = self::slots($person, $day, $medicines, $doses->get($day->toDateString(), collect()));

            return (object) [
                'day' => $day,
                'slots' => $slots->keyBy('slot'),
                'taken' => $slots->sum('taken'),
                'total' => $slots->sum('total'),
                'bp' => $bpDays->contains($day->toDateString()),
            ];
        });
    }
}
