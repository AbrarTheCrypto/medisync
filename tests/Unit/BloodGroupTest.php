<?php

namespace Tests\Unit;

use App\Http\Controllers\PersonController;
use App\Support\BloodBank;
use App\Support\BloodGroup;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Who can give red cells to whom, compared with the well known table, and the list of districts. */
class BloodGroupTest extends TestCase
{
    #[DataProvider('table')]
    public function test_who_can_give_to_whom(string $group, string $givesTo, string $receivesFrom): void
    {
        $this->assertEqualsCanonicalizing(explode(' ', $givesTo), BloodGroup::canGiveTo($group));
        $this->assertEqualsCanonicalizing(explode(' ', $receivesFrom), BloodGroup::canReceiveFrom($group));
    }

    public static function table(): array
    {
        return [
            ['O-', 'O- O+ A- A+ B- B+ AB- AB+', 'O-'], ['O+', 'O+ A+ B+ AB+', 'O- O+'],
            ['A-', 'A- A+ AB- AB+', 'O- A-'], ['A+', 'A+ AB+', 'O- O+ A- A+'],
            ['B-', 'B- B+ AB- AB+', 'O- B-'], ['B+', 'B+ AB+', 'O- O+ B- B+'],
            ['AB-', 'AB- AB+', 'O- A- B- AB-'], ['AB+', 'AB+', 'O- O+ A- A+ B- B+ AB- AB+'],
        ];
    }

    public function test_the_profile_and_the_blood_bank_know_the_same_groups(): void
    {
        $this->assertEqualsCanonicalizing(PersonController::BLOOD, BloodGroup::groups());
    }

    public function test_all_64_districts_have_a_name_in_both_languages(): void
    {
        $this->assertCount(64, BloodBank::districts());
        $this->assertSame("Cox's Bazar", BloodBank::districts()["Cox's Bazar"]);

        app()->setLocale('bn');
        $this->assertCount(64, array_unique(BloodBank::districts()));
        $this->assertSame([], preg_grep('/^\p{Bengali}+$/u', BloodBank::districts(), PREG_GREP_INVERT));
    }
}
