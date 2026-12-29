<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\TransformsRequest;
use Normalizer;

/**
 * Makes typed text the same everywhere, before the rate limits and the controllers see it:
 * numbers may be typed as ১২৮ or 128, and an email with or without capital letters.
 */
class CleanInput extends TransformsRequest
{
    private const NUMBERS = [
        'systolic', 'diastolic', 'pulse', 'value', 'birth_year', 'target_systolic', 'target_diastolic',
        'morning', 'noon', 'evening', 'night', 'stock', 'add', 'days', 'bags',
    ];

    /** Here a zero in front counts. The date of a strip is typed on browsers that have no field for a month. */
    private const DIGITS = ['phone', 'bmdc_no', 'code', 'expires_on'];

    /** Only two forms send a list: level[] of an invitation and medicines[] of a prescription. Any other list would break the page. */
    protected function cleanValue($key, $value)
    {
        return is_array($value) && ! preg_match('/^(level$|medicines(\.\d+)?$)/', $key) ? null : parent::cleanValue($key, $value);
    }

    protected function transform($key, $value)
    {
        if (is_float($value)) {
            $value = (string) $value;                        // 6.4 from a program is read like 6.4 from a form
        }

        if (! is_string($value)) {
            return $value;
        }

        $value = Normalizer::normalize(mb_scrub($value));    // broken letters would stop the database, and keyboards type ড় and য় in two ways
        $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value);   // signs that nobody can see, like a zero byte, would stop passwords and dates

        return match (true) {
            in_array($key, self::NUMBERS, true) => preg_replace('/^0+(?=\d)/', '', latinDigits($value)),          // 080 is 80
            in_array($key, self::DIGITS, true) => latinDigits($value),
            $key === 'email' => mb_strtolower($value),
            default => $value,
        };
    }
}
