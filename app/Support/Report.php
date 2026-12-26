<?php

namespace App\Support;

use App\Models\Person;

/** Everything on one page for a doctor: averages, readings, medicines and how many were taken. */
class Report
{
    public const DAYS = 30;

    public static function for(Person $person): array
    {
        $readings = $person->recentReadings(self::DAYS)->get()->groupBy('type');
        $bp = $readings->get('bp', collect());
        $week = DayPlan::week($person, $bp);

        return [
            'person' => $person,
            'since' => today()->subDays(self::DAYS - 1),
            'bp' => $bp,
            ...BloodPressure::summary($person, $bp),
            // The most serious group first, and in this group the highest upper number
            'highest' => $bp->sortByDesc(fn ($r) => [array_search($r->group(), BloodPressure::GROUPS, true), $r->systolic])->first(),
            'sugar' => $readings->get('sugar', collect()),
            'weight' => $readings->get('weight', collect()),
            'symptoms' => $readings->get('symptom', collect()),
            'medicines' => $person->currentMedicines(),
            'week' => $week,
            'score' => CareScore::for($person, $week, $bp),
        ];
    }
}
