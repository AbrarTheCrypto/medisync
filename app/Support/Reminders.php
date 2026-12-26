<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** What one user has to be reminded of: a medicine that is due, a pressure or sugar to measure again, tablets that end soon, and for a donor: somebody needs blood. */
class Reminders
{
    /** Everything that became due between these two moments. Each one has a title, a text and a link. Nobody is woken up for the example family. */
    public static function between(User $user, Carbon $from, Carbon $to): Collection
    {
        $isNow = fn (?Carbon $at) => $at && $at->gt($from) && $at->lte($to);

        $people = $user->family()->where('is_sample', false)->load('medicines')->filter(fn ($person) => $user->can('manage', $person));

        $reminders = $people->flatMap(function ($person) use ($from, $isNow) {
            // The plan of the day of $from: shortly after midnight the dose of 23:59 is one of yesterday.
            $medicines = DayPlan::slots($person, $from)
                ->filter(fn ($slot) => $isNow($slot->at) && $slot->taken < $slot->total)
                ->map(fn ($slot) => [
                    'title' => $person->shortName().': '.__($slot->slot.' medicine').' 💊',
                    'text' => $slot->items->whereNull('dose')->pluck('medicine.name')->implode(', '),       // not the ones that were taken already
                    'url' => route('today', $person),
                ]);

            $again = collect(['bp', 'sugar'])
                ->map(fn ($type) => $person->readings()->where('type', $type)->first())
                ->filter(fn ($reading) => $reading && $isNow($reading->measureAgainAt()))
                ->map(fn ($reading) => [
                    'title' => $person->shortName().': '.__('Time to measure again'),
                    'text' => __('The last one was :reading.', ['reading' => $reading->inWords()]),
                    'url' => route('reading.create', [$person, 'type' => $reading->type]),
                ]);

            // Three days and one day before the last tablet, at ten in the morning
            $buy = $isNow($from->copy()->setTime(10, 0))
                ? Stock::toBuy($person)->whereIn('days', [3, 1])->map(fn ($one) => [
                    'title' => $person->shortName().': '.__('Buy new tablets'),
                    'text' => $one->medicine->name.'. '.Stock::inWords($one),
                    'url' => route('stock', $person),
                ])
                : [];

            return $medicines->concat($again)->concat($buy);
        });

        return $reminders->toBase()->concat(self::blood($user, $from, $to))->values();
    }

    /** New requests that this donor can help with. Only the group, the hospital and the day, the rest is behind the login. */
    private static function blood(User $user, Carbon $from, Carbon $to): Collection
    {
        $donor = $user->donor()->with('user')->first();
        $requests = $donor ? BloodBank::requestsFor($donor)->whereBetween('created_at', [$from, $to])->get() : collect();

        return $requests->toBase()->map(fn ($one) => [
            'title' => __(':group blood is needed', ['group' => $one->blood_group]),
            'text' => $one->hospital.', '.nearDay($one->needed_on),
            'url' => route('blood'),
        ]);
    }

    /** Runs every minute (routes/console.php) and wakes up the phones of everyone who has something due. */
    public static function send(Carbon $from, Carbon $to): int
    {
        $sent = 0;

        foreach (User::has('devices')->whereNull('blocked_at')->cursor() as $user) {     // one family after the other, so that the memory never gets full
            if (self::between($user, $from, $to)->isNotEmpty()) {
                foreach ($user->devices()->get() as $device) {
                    rescue(fn () => Push::wake($device));      // one phone that does not answer must not stop the others
                    $sent++;
                }
            }
        }

        return $sent;
    }
}
