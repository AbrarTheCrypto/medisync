<?php

namespace App\Support;

/**
 * Blood sugar rules in one place, in mmol/L, for people with diabetes at home.
 * The limits follow the diabetes guideline of Bangladesh (DGHS 2023), the ADA, the CDC and the NHS.
 */
class BloodSugar
{
    /** From low to dangerous */
    public const GROUPS = ['sugar-very-low', 'sugar-low', 'sugar-normal', 'sugar-high', 'sugar-very-high', 'sugar-danger'];

    /** $when is fasting, after or random. An empty stomach has a lower limit than two hours after a meal. */
    public static function group(float $value, ?string $when = null): string
    {
        return match (true) {
            $value < 3.0 => 'sugar-very-low',
            $value < 4.0 => 'sugar-low',
            $value > 16.7 => 'sugar-danger',
            $value > 13.9 => 'sugar-very-high',
            $value > ($when === 'fasting' ? 7.0 : 10.0) => 'sugar-high',
            default => 'sugar-normal',
        };
    }

    public static function label(string $group): string
    {
        return __([
            'sugar-very-low' => 'Dangerously low',
            'sugar-low' => 'Low',
            'sugar-normal' => 'In the target',
            'sugar-high' => 'High',
            'sugar-very-high' => 'Very high',
            'sugar-danger' => 'Dangerously high',
        ][$group]);
    }
}
