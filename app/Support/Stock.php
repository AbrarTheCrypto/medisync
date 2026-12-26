<?php

namespace App\Support;

use App\Models\Medicine;
use App\Models\Person;
use Illuminate\Support\Collection;

/**
 * The tablets at home: until when they last, and how many to buy.
 *
 * It walks through the plan of the next 30 days, dose after dose, and takes the tablets away.
 * The stock page, the medicine list, the Today page and the reminder to buy all read from here.
 */
class Stock
{
    /** The list for the pharmacy plans so many days ahead. */
    public const DAYS = 30;

    /** From so many days before the end it is time to buy. */
    public const LOW = 7;

    /** One entry for every medicine that is taken now. What ends first comes first. */
    public static function of(Person $person): Collection
    {
        $today = $person->doses()->where('date', today()->toDateString())->get()->groupBy('medicine_id');

        return $person->currentMedicines()
            ->map(fn ($medicine) => self::look($medicine, $person, $today->get($medicine->id, collect())->pluck('slot')->all()))
            ->sortBy(fn ($one) => $one->runsOut ?? today()->addYear())
            ->values();
    }

    /** What belongs on the list for the pharmacy */
    public static function toBuy(Person $person): Collection
    {
        return self::of($person)->whereIn('state', ['out', 'expired', 'low'])->values();
    }

    /**
     * last     the last dose that has a tablet, and slot is its time of day
     * runsOut  the first dose without one, null when the tablets last for 30 days or for the whole course
     * buy      tablets that are missing for the next 30 days
     * state    unknown (nobody has counted), expired, out, low or ok
     */
    private static function look(Medicine $medicine, Person $person, array $takenToday): object
    {
        $expired = (bool) $medicine->expires_on?->isBefore(today());
        $left = $expired ? 0 : (float) $medicine->stock;
        $last = $lastSlot = $runsOut = null;

        for ($i = 0; $i < self::DAYS; $i++) {
            foreach (Person::SLOTS as $slot) {
                $at = today()->addDays($i)->setTimeFromTimeString($person->timeOf($slot));

                if (! $medicine->isPlanned($at, $slot) || ($i === 0 && in_array($slot, $takenToday, true))) {
                    continue;
                }

                $left -= $medicine->{$slot};

                if ($left < 0) {
                    $runsOut ??= $at;
                } else {
                    [$last, $lastSlot] = [$at, $slot];
                }
            }
        }

        $days = $runsOut ? (int) today()->diffInDays($runsOut->copy()->startOfDay()) : null;

        return (object) [
            'medicine' => $medicine, 'last' => $last, 'slot' => $lastSlot, 'runsOut' => $runsOut, 'days' => $days,
            'buy' => (int) ceil(max(0, -$left)),
            'state' => match (true) {
                $medicine->stock === null => 'unknown',
                $expired && $medicine->stock > 0 => 'expired',
                $runsOut && $last === null => 'out',
                $runsOut && $days <= self::LOW => 'low',
                default => 'ok',
            },
            // The date on the strip is close, or some tablets will be too old before their turn comes.
            'oldSoon' => ! $expired && $medicine->expires_on && ($medicine->expires_on->lte(today()->addDays(self::DAYS)) || $last?->gt($medicine->expires_on->endOfDay())),
        ];
    }

    /** "Enough until 2 January, night" */
    public static function inWords(object $one): string
    {
        return match (true) {
            $one->state === 'unknown' => __('Not counted yet'),
            $one->state === 'expired' => __('Too old, the date on the strip is over'),
            $one->state === 'out' => __('No tablet left for the next dose'),
            $one->runsOut && $one->last->isToday() => __('Enough until today, :slot', ['slot' => mb_strtolower(__($one->slot))]),
            $one->runsOut !== null => __('Enough until :day, :slot', ['day' => day($one->last), 'slot' => mb_strtolower(__($one->slot))]),
            $one->medicine->ends_at?->lt(today()->addDays(self::DAYS)) => __('Enough until the end'),
            default => __('Enough for more than :n days', ['n' => num(self::DAYS)]),
        };
    }
}
