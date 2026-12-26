<?php

namespace Tests\Unit;

use App\Support\CareScore;
use App\Support\DoctorScore;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The two open scores. Here only the counting, the pages are tested in TodayTest and CheckupTest. */
class ScoreTest extends TestCase
{
    #[DataProvider('care')]
    public function test_the_care_score(?float $medicine, ?float $measure, ?float $target, int $score): void
    {
        $this->assertSame($score, CareScore::count(['medicine' => $medicine, 'measure' => $measure, 'target' => $target])['score']);
    }

    public static function care(): array
    {
        return [
            'everything done' => [1, 1, 1, 100], 'nothing done' => [0, 0, 0, 0],
            'only the medicines' => [1, 0, 0, 50], 'only measured' => [0, 1, 0, 30], 'only below the target' => [0, 0, 1, 20],
            'no medicines written: 30 + 20 is all there is' => [null, 1, 0, 60], 'no readings: 50 + 30 is all there is' => [1, 0, null, 63],
        ];
    }

    #[DataProvider('doctors')]
    public function test_the_doctor_score(bool $checked, float $answered, ?float $hours, int $complaints, int $score): void
    {
        $this->assertSame($score, DoctorScore::count($checked, $answered, $hours, $complaints));
    }

    public static function doctors(): array
    {
        return [
            'answers everything in a day' => [true, 1, 24, 0, 100], 'a little slower than a day' => [true, 1, 24.5, 0, 90],
            'three days' => [true, 1, 72, 0, 90], 'slower than three days' => [true, 1, 73, 0, 80],
            'half of the questions answered' => [true, 0.5, 10, 0, 80], 'no answer at all' => [true, 0, null, 0, 40],
            'not checked by the admin' => [false, 1, 10, 0, 60], 'one complaint that was right' => [true, 1, 10, 1, 75],
            'the score never goes below zero' => [true, 0, null, 2, 0],
        ];
    }
}
