<?php

namespace App\Support;

use App\Models\Doctor;

/**
 * The open score of a doctor: 0 to 100. The rule is public.
 *
 *   40 points  an admin checked the certificate
 *   40 points  share of requests that were answered
 *   20 points  half of the answers came within 24 hours (10 points for 72 hours)
 *  -25 points  for every complaint about the doctor that the admin agreed with
 */
class DoctorScore
{
    public const POINTS = ['checked' => 40, 'answered' => 40, 'fast' => 20, 'complaint' => 25];

    /** What is counted. The admin sees these numbers next to the score. */
    public static function facts(Doctor $doctor): object
    {
        $answered = $doctor->checkups->whereNotNull('answered_at');
        $hours = $answered->map(fn ($checkup) => max(0, $checkup->created_at->diffInHours($checkup->answered_at)))->sort()->values();

        return (object) [
            'asked' => $doctor->checkups->count(),
            'answered' => $answered->count(),
            'hours' => $hours->get(intdiv($hours->count() - 1, 2)),             // at least half of the answers were this fast
            'upheld' => $doctor->complaints->where('status', 'upheld')->count(),
        ];
    }

    /** Returns null for a doctor who has no requests yet: "new" is fairer than a low number. */
    public static function for(Doctor $doctor): ?int
    {
        // A question counts as soon as it is answered, or when it waited for 72 hours without an answer.
        $facts = self::facts($doctor);
        $waiting = $doctor->checkups->whereNull('answered_at')->filter(function ($checkup) {
            $end = $checkup->status === 'closed' ? $checkup->updated_at : now();

            return $checkup->created_at->diffInHours($end) >= 72;
        });
        $requests = $facts->answered + $waiting->count();

        if ($requests === 0) {
            return null;
        }

        return self::count($doctor->status === 'verified', $facts->answered / $requests, $facts->hours, $facts->upheld);
    }

    /** Puts the points together. */
    public static function count(bool $verified, float $replyRate, ?float $hours, int $upheld): int
    {
        $fast = match (true) {
            $hours === null => 0,                            // nothing was answered yet
            $hours <= 24 => self::POINTS['fast'],
            $hours <= 72 => self::POINTS['fast'] / 2,
            default => 0,
        };

        return max(0, (int) round(
            ($verified ? self::POINTS['checked'] : 0) + $replyRate * self::POINTS['answered'] + $fast - $upheld * self::POINTS['complaint']
        ));
    }
}
