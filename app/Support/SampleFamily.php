<?php

namespace App\Support;

use App\Models\Dose;
use App\Models\Medicine;
use App\Models\Person;
use App\Models\Reading;
use App\Models\User;

/**
 * An invented father, mother and son with three months of data.
 * A new account starts with them, so that every page shows how it works. The practice rooms (DemoWorld) use them too.
 */
class SampleFamily
{
    public const QUESTION = 'His pressure was high last month. Is the medicine working?';

    public const ANSWER = 'The numbers are coming down well. Keep the same medicine, eat less salt and measure every morning.';

    /** $keeper looks after the profiles and writes the readings. */
    public function __construct(private User $keeper) {}

    /** The example in a new account. The user removes it with one tap, or lets it start again. */
    public static function for(User $user): void
    {
        self::remove($user);
        $family = new self($user);
        $father = $family->father();

        foreach ([$father, $family->mother(), $family->son()] as $person) {
            $person->forceFill(['is_sample' => true])->save();
            $person->log('profile.created');
        }

        $question = $father->checkups()->create([
            'doctor_id' => SampleDoctors::of('Heart')?->id, 'asked_by' => $user->id, 'question' => __(self::QUESTION), 'advice' => __(self::ANSWER), 'status' => 'answered',
            'seen_at' => now()->subDays(2), 'answered_at' => now()->subDay(), 'next_visit' => today()->addDays(12),
        ]);
        $question->forceFill(['created_at' => now()->subDays(2)->subHour()])->save();       // asked before it was read and answered
    }

    /** Only the example goes, the own profiles stay. */
    public static function remove(User $user): void
    {
        Person::where('created_by', $user->id)->whereNull('owner_id')->where('is_sample', true)->delete();
    }

    public function father(?User $owner = null): Person
    {
        $father = $this->person($owner, __('Karim Rahman'), 'Father', 1966, 'male', 'B+', __('High blood pressure, diabetes'), __('Penicillin'));
        $father->contacts()->create(['name' => __('Arif Rahman'), 'relation' => __('Son'), 'phone' => '01000000001']);
        $father->contacts()->create(['name' => __('Tanvir Rahman'), 'relation' => __('Son'), 'phone' => '01000000002']);

        // Medicines: name, [morning, noon, evening, night], food, shape, colour, tablets at home, days to the next dose
        $this->medicine($father, 'Glucozid 80 mg', [1, 0, 0, 0], 'before', 'round', 'white', 19);
        $linatab = $this->medicine($father, 'Linatab M 2.5/500', [1, 0, 0, 1], 'after', 'oval', 'yellow', 34);
        $calcium = $this->medicine($father, 'Calgi-DX 600 mg', [0, 1, 0, 0], 'after', 'oval', 'pink', 6);
        $this->medicine($father, 'Angilock 25 mg', [0, 0, 0, 1], 'after', 'round', 'green', 22);
        $this->stock($calcium, 'counted', 8, 9, 6);
        $this->stock($linatab, 'bought', 12, 42, 3);
        $calcium->update(['expires_on' => today()->addMonth()->endOfMonth()]);

        mt_srand(41);                                       // the same believable numbers every time
        $this->pressure($father, 146, 90, 128, 79, 75);
        $this->numbers($father, 'sugar', 8.4, 6.6, 12);
        $this->numbers($father, 'weight', 74.2, 71.8, 10);
        $this->doses($father, 90);
        mt_srand();
        $father->readings()->create(['added_by' => $this->keeper->id, 'type' => 'symptom', 'note' => __('Dizzy'), 'taken_at' => now()->subDays(6)->setTime(10, 20)]);

        return $father;
    }

    public function mother(): Person
    {
        $mother = $this->person(null, __('Salma Rahman'), 'Mother', 1972, 'female', 'O+', __('High blood pressure'), null);
        $mother->contacts()->create(['name' => __('Arif Rahman'), 'relation' => __('Son'), 'phone' => '01000000001']);

        $this->medicine($mother, 'Linax Plus 2.5/500', [1, 0, 0, 1], 'after', 'oval', 'blue', 5);
        $this->medicine($mother, 'Olmesartan 20 mg', [1, 0, 0, 0], 'before', 'oval', 'orange', 12);
        $this->medicine($mother, 'Calcium 500 mg', [0, 1, 0, 0], 'after', 'round', 'pink', 20);
        $this->medicine($mother, 'Vitamin D3 40000 IU', [0, 1, 0, 0], 'with', 'capsule', 'orange', 4, 7);

        mt_srand(42);
        $this->pressure($mother, 134, 86, 131, 82, 60);
        $this->doses($mother, 78);
        mt_srand();

        return $mother;
    }

    public function son(?User $owner = null): Person
    {
        $son = $this->person($owner, __('Arif Rahman'), $owner ? 'Me' : 'Son', 1999, 'male', 'B+', null, null);

        $this->medicine($son, 'Calnor', [1, 0, 0, 1], 'after', 'round', 'white', 26);
        $this->medicine($son, 'Indever 20 mg', [1, 0, 0, 1], 'after', 'round', 'pink', 31);
        $this->medicine($son, 'Lopirel 75 mg', [0, 1, 0, 0], 'after', 'round', 'red', 17);
        $this->medicine($son, 'Rosu 5 mg', [0, 0, 0, 1], 'after', 'round', 'yellow', 24);
        $this->medicine($son, 'Nortin 10 mg', [0, 0, 0, 1], 'after', 'round', 'orange', 15);

        mt_srand(43);
        $this->pressure($son, 124, 81, 119, 77, 20);
        $this->doses($son, 88);
        mt_srand();

        return $son;
    }

    public function person(?User $owner, string $name, string $relation, int $year, string $sex, string $blood, ?string $conditions, ?string $allergies): Person
    {
        $person = new Person([
            'name' => $name, 'relation' => $relation, 'birth_year' => $year, 'sex' => $sex,
            'blood_group' => $blood, 'conditions' => $conditions, 'allergies' => $allergies,
        ]);
        $person->forceFill(['owner_id' => $owner?->id, 'created_by' => $this->keeper->id])->save();

        return $person;
    }

    public function medicine(Person $person, string $name, array $dose, string $food, string $shape, string $colour, int $stock, int $every = 1): Medicine
    {
        return $person->medicines()->create([
            'name' => $name, 'morning' => $dose[0], 'noon' => $dose[1], 'evening' => $dose[2], 'night' => $dose[3], 'every' => $every,
            'food' => $food, 'shape' => $shape, 'colour' => $colour, 'stock' => $stock, 'starts_at' => today()->subDays(28),
        ]);
    }

    /** One line of the stock page: some days ago tablets were bought or counted. */
    private function stock(Medicine $medicine, string $kind, int $before, int $after, int $daysAgo): void
    {
        $medicine->stockEntries()->make(['user_id' => $this->keeper->id, 'kind' => $kind, 'before' => $before, 'after' => $after])
            ->forceFill(['created_at' => now()->subDays($daysAgo)->setTime(18, 10)])->save();
    }

    /** Blood pressure that moves slowly from one level to another, a little higher in the morning. */
    public function pressure(Person $person, int $sysFrom, int $diaFrom, int $sysTo, int $diaTo, int $days): void
    {
        $rows = [];

        for ($ago = $days; $ago >= 0; $ago--) {
            if (mt_rand(1, 100) > 72 && $ago > 1) {
                continue;                                   // nobody measures every single day
            }

            $done = 1 - $ago / $days;

            foreach ([[8, 4], [21, -2]] as [$hour, $extra]) {
                $at = now()->subDays($ago)->setTime($hour, mt_rand(0, 40));

                if ($at->isFuture() || ($hour === 21 && mt_rand(1, 100) > 45)) {
                    continue;
                }

                $rows[] = [
                    'person_id' => $person->id, 'added_by' => $this->keeper->id, 'type' => 'bp', 'context' => 'left',
                    'systolic' => (int) round($sysFrom + ($sysTo - $sysFrom) * $done) + $extra + mt_rand(-5, 5),
                    'diastolic' => (int) round($diaFrom + ($diaTo - $diaFrom) * $done) + intdiv($extra, 2) + mt_rand(-3, 3),
                    'pulse' => mt_rand(68, 82), 'taken_at' => $at, 'created_at' => $at, 'updated_at' => $at,
                ];
            }
        }

        Reading::insert($rows);
    }

    private function numbers(Person $person, string $type, float $from, float $to, int $count): void
    {
        $rows = [];

        for ($i = 0; $i <= $count; $i++) {
            $at = now()->subDays(($count - $i) * 6)->setTime(7, 10)->min(now());
            $rows[] = [
                'person_id' => $person->id, 'added_by' => $this->keeper->id, 'type' => $type, 'context' => $type === 'sugar' ? 'fasting' : null,
                'value' => round($from + ($to - $from) * $i / $count + mt_rand(-4, 4) / 10, 1),
                'taken_at' => $at, 'created_at' => $at, 'updated_at' => $at,
            ];
        }

        Reading::insert($rows);
    }

    /** Two weeks of doses. The percentage says how many of them were taken. The latest one of today stays open, so a visitor has something to press. */
    public function doses(Person $person, int $percent): void
    {
        $rows = [];
        $medicines = $person->medicines()->get();

        for ($ago = 14; $ago >= 0; $ago--) {
            $slots = DayPlan::slots($person, today()->subDays($ago), $medicines, collect())->reject(fn ($slot) => $slot->at->isFuture());

            foreach ($ago === 0 ? $slots->slice(0, -1) : $slots as $slot) {
                if ($ago > 0 && mt_rand(1, 100) > $percent) {
                    continue;
                }

                foreach ($slot->items as $item) {
                    $rows[] = [
                        'medicine_id' => $item->medicine->id, 'person_id' => $person->id, 'marked_by' => $person->owner_id ?? $person->created_by,
                        'date' => $slot->at->toDateString(), 'slot' => $slot->slot, 'created_at' => $slot->at, 'updated_at' => $slot->at,
                    ];
                }
            }
        }

        Dose::insert($rows);
    }
}
