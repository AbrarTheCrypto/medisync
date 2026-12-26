<?php

namespace App\Support;

use App\Models\Person;
use Illuminate\Support\Collection;

/**
 * The care score: 0 to 100 for the last 7 days. The rule is public.
 *
 *   50 points  medicines taken
 *   30 points  blood pressure measured on 3 different days
 *   20 points  readings below the target
 *
 * A part that has no data is left out and the rest is scaled up to 100.
 */
class CareScore
{
    public const POINTS = ['medicine' => 50, 'measure' => 30, 'target' => 20];

    public const BP_DAYS = 3;

    /** $week comes from DayPlan, $pressures are the blood pressure readings of at least these days. */
    public static function for(Person $person, Collection $week, Collection $pressures): ?array
    {
        $readings = $pressures->where('taken_at', '>=', today()->subDays(6));
        $good = $readings->filter(fn ($reading) => $reading->systolic >= 90 && $reading->atTarget($person));

        // Doses whose time has not come yet do not count against anyone.
        $slots = $week->flatMap(fn ($day) => $day->slots->values())
            ->reject(fn ($slot) => in_array($slot->state, ['later', 'due']));
        $total = $slots->sum('total');

        $parts = [
            'medicine' => $total > 0 ? $slots->sum('taken') / $total : null,
            'measure' => min(1, $week->where('bp', true)->count() / self::BP_DAYS),
            'target' => $readings->isNotEmpty() ? $good->count() / $readings->count() : null,
        ];

        // Nothing to judge yet: a new profile gets no score instead of a zero.
        if ($parts['medicine'] === null && $parts['target'] === null) {
            return null;
        }

        return self::count($parts);
    }

    /** Turn the parts (0 to 1, or null when there is no data) into a score. */
    public static function count(array $parts): array
    {
        $earned = 0;
        $possible = 0;
        $percent = [];

        foreach (self::POINTS as $name => $points) {
            if ($parts[$name] === null) {
                $percent[$name] = null;                      // no data: this part does not count

                continue;
            }

            $earned += $parts[$name] * $points;
            $possible += $points;
            $percent[$name] = (int) round($parts[$name] * 100);
        }

        return ['score' => (int) round($earned / $possible * 100), 'parts' => $percent];
    }
}
