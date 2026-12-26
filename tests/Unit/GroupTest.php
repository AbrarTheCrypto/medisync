<?php

namespace Tests\Unit;

use App\Models\Reading;
use App\Support\BloodPressure;
use App\Support\BloodSugar;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** What a number means. The borders are the ones on the page with the rules. */
class GroupTest extends TestCase
{
    #[DataProvider('pressures')]
    public function test_the_group_of_a_pressure(int $systolic, int $diastolic, string $group): void
    {
        $this->assertSame($group, BloodPressure::group($systolic, $diastolic));
    }

    public static function pressures(): array
    {
        return [
            [90, 60, 'normal'], [119, 79, 'normal'], [120, 79, 'raised'], [129, 79, 'raised'],
            [130, 79, 'high1'], [110, 80, 'high1'], [139, 89, 'high1'], [140, 89, 'high2'], [139, 90, 'high2'], [180, 120, 'high2'],
            [181, 80, 'severe'], [170, 121, 'severe'], [89, 70, 'low'], [85, 80, 'low'], [100, 59, 'low'],
        ];
    }

    #[DataProvider('sugars')]
    public function test_the_group_of_a_sugar(float $value, string $when, string $group): void
    {
        $this->assertSame($group, BloodSugar::group($value, $when));
    }

    public static function sugars(): array
    {
        return [
            [2.9, 'random', 'sugar-very-low'], [3.0, 'random', 'sugar-low'], [3.9, 'fasting', 'sugar-low'], [4.0, 'fasting', 'sugar-normal'],
            [7.0, 'fasting', 'sugar-normal'], [7.1, 'fasting', 'sugar-high'], [7.1, 'after', 'sugar-normal'],     // an empty stomach has its own limit
            [10.0, 'after', 'sugar-normal'], [10.1, 'after', 'sugar-high'], [13.9, 'random', 'sugar-high'],
            [14.0, 'random', 'sugar-very-high'], [16.7, 'fasting', 'sugar-very-high'], [16.8, 'fasting', 'sugar-danger'],
        ];
    }

    public function test_a_pulse_under_50_or_over_120_is_unusual(): void
    {
        $unusual = fn (?int $pulse) => (new Reading(['pulse' => $pulse]))->hasOddPulse();

        $this->assertSame([true, false, false, true, false], array_map($unusual, [49, 50, 120, 121, null]));
    }
}
