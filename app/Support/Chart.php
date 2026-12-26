<?php

namespace App\Support;

use App\Models\Person;
use Illuminate\Support\Collection;

/** Gets readings ready for the charts in js/app.js, so that a phone screen never has too many marks. */
class Chart
{
    /**
     * 7 days: every reading. 30 days: the average of each day. 90 days: the average of each week.
     * Returns one row for each mark: short and label (the day), high and low (the numbers), look (the colour), text and word.
     */
    public static function pressure(Person $person, Collection $readings, int $days): array
    {
        $readings = $readings->where('taken_at', '>=', today()->subDays($days - 1))->sortBy('taken_at');

        $groups = match (true) {
            $days <= 7 => $readings->map(fn ($r) => collect([$r]))->values(),
            $days <= 30 => $readings->groupBy(fn ($r) => $r->taken_at->toDateString())->values(),
            default => $readings->groupBy(fn ($r) => (int) floor($r->taken_at->copy()->startOfDay()->diffInDays(today()) / 7))->values(),
        };

        return $groups->map(function ($group) use ($person, $days) {
            $average = BloodPressure::average($group);
            [$first, $last] = [$group->first()->taken_at, $group->last()->taken_at];
            $bp = BloodPressure::group($average['systolic'], $average['diastolic']);

            return [
                'short' => $days <= 7 ? num($first->format('j')) : num($first->format('j/n')),
                'label' => match (true) {
                    $days <= 7 => nearDay($first).', '.clock($first),
                    $days <= 30 => day($first),
                    default => $first->isSameDay($last) ? day($first) : day($first).' - '.day($last),
                },
                'high' => $average['systolic'],
                'low' => $average['diastolic'],
                'look' => match (true) {
                    $bp === 'low' => 'low',
                    $person->isBelowTarget($average['systolic'], $average['diastolic']) => 'ok',
                    $bp === 'high2' || $bp === 'severe' => 'high',
                    default => 'mid',
                },
                'text' => num($average['systolic'].'/'.$average['diastolic']),
                'word' => BloodPressure::label($bp),
            ];
        })->all();
    }

    /** Sugar and weight: one point for each reading. */
    public static function line(Collection $readings): array
    {
        return $readings->sortBy('taken_at')->values()->map(fn ($r) => [
            'short' => num($r->taken_at->format('j/n')),
            'label' => nearDay($r->taken_at).', '.clock($r->taken_at),
            'high' => $r->value,
            'text' => $r->inWords(),
        ])->all();
    }
}
