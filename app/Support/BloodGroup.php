<?php

namespace App\Support;

/**
 * Who can give blood to whom (red cells). A group is made of marks: A, B and +. The O and the - only say that a mark is missing.
 * Blood fits when it brings no mark that the other body does not have. So O- fits everybody, and AB+ can take from everybody.
 */
class BloodGroup
{
    public static function groups(): array
    {
        return ['A+', 'B+', 'AB+', 'O+', 'A-', 'B-', 'AB-', 'O-'];
    }

    public static function canGiveTo(string $group): array
    {
        return array_values(array_filter(self::groups(), fn ($other) => self::fits($group, $other)));
    }

    public static function canReceiveFrom(string $group): array
    {
        return array_values(array_filter(self::groups(), fn ($other) => self::fits($other, $group)));
    }

    /** For the page: the minus is the long one, so that nobody reads over it. */
    public static function label(string $group): string
    {
        return str_replace('-', '−', $group);
    }

    private static function fits(string $donor, string $patient): bool
    {
        return array_diff(str_split($donor), ['O', '-'], str_split($patient)) === [];
    }
}
