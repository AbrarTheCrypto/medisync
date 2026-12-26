<?php

namespace Tests\Feature;

use App\Models\Medicine;
use App\Support\DayPlan;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Add a medicine, change the dose, stop it and refill it. */
class MedicineTest extends TestCase
{
    /** What the form sends: one tablet in the morning and one at night. */
    private function form(array $more): array
    {
        return [
            'name' => 'Metformin 500 mg', 'morning' => 1, 'noon' => 0, 'evening' => 0, 'night' => 1, 'every' => 1,
            'food' => 'after', 'shape' => 'oval', 'colour' => 'yellow', 'stock' => '', 'days' => '', ...$more,
        ];
    }

    private function add(array $more = [])
    {
        return $this->post(route('medicine.store', $this->person), $this->form($more));
    }

    private function change(Medicine $medicine, array $more = [])
    {
        return $this->put(route('medicine.update', [$this->person, $medicine]), $this->form($more));
    }

    private function stop(Medicine $medicine)
    {
        return $this->post(route('medicine.stop', [$this->person, $medicine]));
    }

    /** What has to be taken on this day, like ['morning 1', 'night 2'] */
    private function plan(string $day): array
    {
        return DayPlan::slots($this->person->fresh(), now()->parse($day))->map(fn ($slot) => $slot->slot.' '.$slot->items->sum('units'))->all();
    }

    /** The next days on which there is something to take. */
    private function days(): array
    {
        return array_values(array_filter(array_map(fn ($n) => today()->addDays($n)->toDateString(), range(0, 70)), $this->plan(...)));
    }

    public function test_a_medicine_can_be_added_and_taken_back(): void
    {
        $this->add(['morning' => '০.৫', 'stock' => '৩০'])->assertRedirect(route('medicines', $this->person));

        $this->assertSame(['½+0+1', 30.0, null], [Medicine::first()->dose(), Medicine::first()->stock, Medicine::first()->ends_at]);

        $this->delete(session('undo'))->assertRedirect(route('medicines', $this->person));
        $this->assertDatabaseCount('medicines', 0);
    }

    public function test_mistakes_are_refused(): void
    {
        $this->add(['morning' => 0, 'night' => 0])->assertSessionHasErrors('dose');
        $this->add(['morning' => 11, 'stock' => -5, 'days' => 400])->assertSessionHasErrors(['morning', 'stock', 'days']);
        $this->add(['every' => 3])->assertSessionHasErrors('every');
        $this->add(['every' => 7])->assertSessionHasErrors('first');                 // weekly, but no first day
        $this->add(['every' => 7, 'first' => '2026-12-25'])->assertSessionHasErrors('first');
    }

    /** Two rows would mean a double dose. */
    public function test_the_same_medicine_is_never_on_the_list_twice(): void
    {
        $this->add();
        $this->add(['name' => 'metformin 500 MG'])->assertSessionHasErrors('name');
        $this->change($this->medicine(['name' => 'Calcium 500 mg']))->assertSessionHasErrors('name');

        $this->add(['name' => "বড\u{09BC}ি"])->assertSessionHasNoErrors();             // the letter ড় can be two signs
        $this->add(['name' => "ব\u{09DC}ি"])->assertSessionHasErrors('name');          // or one
    }

    /** After more than an hour the tablet was most likely taken before the app was opened. */
    public function test_a_new_medicine_asks_only_for_doses_of_the_last_hour_and_later(): void
    {
        foreach (['00:30' => ['morning 1', 'night 1'], '08:45' => ['morning 1', 'night 1'], '10:30' => ['night 1'], '23:30' => []] as $time => $today) {
            $this->clockIs($time);
            $this->add();
            $this->assertSame([[], $today, ['morning 1', 'night 1']], array_map($this->plan(...), ['2026-12-25', '2026-12-26', '2026-12-27']));
            Medicine::first()->delete();
        }
    }

    /** Added at noon: the first tablet is tonight, the last one in the morning of the eighth day. */
    public function test_seven_days_of_1_0_1_are_fourteen_tablets(): void
    {
        $this->add(['days' => 7]);
        $this->assertCount(14, array_merge(...array_map($this->plan(...), $this->days())));
        $this->assertSame('2027-01-02', Medicine::first()->lastDay($this->person)->toDateString());

        $this->change(Medicine::first(), ['days' => 10]);
        $this->assertSame('2027-01-05', Medicine::first()->lastDay($this->person)->toDateString());

        $this->add(['name' => 'Only at night', 'morning' => 0, 'days' => 7]);
        $this->assertSame('2027-01-01', Medicine::latest('id')->first()->lastDay($this->person)->toDateString());
    }

    /** The medicine is ten days old and had no end. "5 days" means from now on, not from the first day. */
    public function test_a_medicine_can_get_an_end_later(): void
    {
        $this->change($medicine = $this->medicine(), ['days' => 5]);

        $this->assertSame('2026-12-31', $medicine->refresh()->lastDay($this->person)->toDateString());
    }

    #[DataProvider('rhythms')]
    public function test_the_plan_follows_the_rhythm(int $every, array $days, string $words): void
    {
        $this->add(['every' => $every, 'first' => $days[0], 'days' => 60])->assertSessionHasNoErrors();
        $this->assertSame($days, array_slice($this->days(), 0, 3));
        $medicine = Medicine::first();
        $this->assertSame([$days[0], last($this->days())], [$medicine->nextDay()->toDateString(), $medicine->lastDay($this->person)->toDateString()]);
        $this->get(route('report', $this->person))->assertSee("1+0+1, $words");      // no doctor may think that it is a daily tablet
    }

    public static function rhythms(): array
    {
        return [
            [2, ['2026-12-28', '2026-12-30', '2027-01-01'], 'every other day'], [7, ['2026-12-26', '2027-01-02', '2027-01-09'], 'once a week'],
            [30, ['2026-12-28', '2027-01-27'], 'every 30 days'],
        ];
    }

    /** At 8:30 the tablet of 8:00 is still open. It is asked once, with the new dose. */
    public function test_a_new_dose_counts_from_now_on_and_the_old_days_keep_the_old_one(): void
    {
        $this->clockIs('08:30');
        $this->change($this->taken($this->medicine(), date: '2026-12-25'), ['morning' => 2])->assertSessionHasNoErrors();

        $this->assertSame([['morning 1', 'night 1'], ['morning 2', 'night 1']], array_map($this->plan(...), ['2026-12-25', '2026-12-26']));
        $this->assertSame(['2+0+1'], $this->person->fresh()->currentMedicines()->map->dose()->values()->all());
    }

    public function test_a_weekly_medicine_keeps_its_day_after_a_new_dose(): void
    {
        $monday = $this->taken($this->medicine(['every' => 7, 'starts_at' => '2026-12-21']), date: '2026-12-21');
        $this->change($monday, ['morning' => 2]);            // on Saturday

        $this->assertSame(['2026-12-28', '2027-01-04'], array_slice($this->days(), 0, 2));
    }

    public function test_all_other_changes_stay_in_the_same_row(): void
    {
        $medicine = $this->medicine();
        $this->change($medicine, ['night' => 2]);            // nothing was taken yet, so this only corrects a mistake
        $this->change($this->taken($medicine), ['night' => 2, 'colour' => 'pink']);

        $this->assertDatabaseCount('medicines', 1);
        $this->assertSame(['1+0+2', 'pink'], [$medicine->refresh()->dose(), $medicine->colour]);
    }

    /** One tablet at 8:00 and one at 23:30. One of them was taken, and then the medicine was changed. */
    #[DataProvider('changes')]
    public function test_a_change_asks_for_no_tablet_twice_and_forgets_none(string $taken, string $changedAt, array $change, array $plan): void
    {
        $this->person->update(['night_time' => '23:30']);
        $medicine = $this->taken($this->medicine(), $taken);
        $this->clockIs($changedAt);
        $this->change($medicine, $change);

        $this->assertSame($plan, $this->plan('2026-12-26'));
    }

    public static function changes(): array
    {
        return [
            'another dose' => ['morning', '08:30', ['morning' => 2], ['morning 1', 'night 1']],
            'another name' => ['morning', '08:30', ['name' => 'Metformin 850 mg'], ['morning 1', 'night 1']],
            'the night was taken early, the evening is new' => ['night', '17:10', ['evening' => 2], ['evening 2', 'night 1']],
            'after midnight' => ['night', '2026-12-27 00:20', ['name' => 'Metformin 850 mg'], ['morning 1', 'night 1']],
        ];
    }

    /** The rhythm of a medicine can only be changed in this way. */
    public function test_a_tablet_that_was_taken_is_not_asked_again_after_stop_and_add_again(): void
    {
        $this->clockIs('08:30');
        $this->stop($this->taken($this->medicine()));
        $this->add(['every' => 2, 'first' => '2026-12-26']);

        $this->assertSame(['morning 1', 'night 1'], $this->plan('2026-12-26'));
    }

    public function test_a_wrong_tap_can_be_taken_back_after_a_change_of_the_dose(): void
    {
        $this->clockIs('08:30');
        $medicine = $this->medicine(['stock' => 20]);
        $this->post(route('dose.store', $this->person), $morning = ['slot' => 'morning', 'date' => '2026-12-26']);
        $this->change($medicine, ['night' => 2]);
        $this->delete(route('dose.destroy', [$this->person, ...$morning]));

        $this->assertSame(['morning 1', 'night 2'], $this->plan('2026-12-26'));
        $this->assertSame([20.0], $this->person->fresh()->currentMedicines()->pluck('stock')->all());
    }

    public function test_a_stopped_medicine_is_not_asked_any_more_but_the_old_days_stay(): void
    {
        $this->clockIs('15:00');                             // the tablet of 8:00 was taken, the one of 14:00 was not
        $this->stop($medicine = $this->taken($this->medicine(['noon' => 1, 'night' => 0])));
        $this->assertSame([['morning 1', 'noon 1'], ['morning 1'], []], array_map($this->plan(...), ['2026-12-25', '2026-12-26', '2026-12-27']));

        $this->delete($undo = session('undo'));              // on the same day only
        $this->assertFalse($medicine->refresh()->hasEnded());

        $this->stop($medicine);
        $this->assertCount(0, $this->get(route('report', $this->person))->viewData('report')['medicines']);
        $this->stop($medicine)->assertNotFound();            // a second tap changes nothing
        $this->change($medicine)->assertNotFound();
        $this->clockIs('2026-12-27 08:00');
        $this->delete($undo)->assertNotFound();
    }

    /** Stopped and added again. Then somebody goes back to the old page and taps "Undo" there. */
    public function test_undo_never_brings_the_same_medicine_on_the_list_twice(): void
    {
        $undo = $this->stop($this->medicine())->getSession()->get('undo');
        $this->add();
        $this->delete($undo);

        $this->assertCount(1, $this->person->fresh()->currentMedicines());
    }
}
