<?php

namespace Tests\Feature;

use App\Models\Dose;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The Today page: "I took it" and "undo", the week and the care score. One tablet at 8:00 and one at 22:00. */
class TodayTest extends TestCase
{
    /** What the page knows: slots, week, score and so on. */
    private function page(string $what)
    {
        return $this->get(route('today', $this->person))->assertOk()->viewData($what);
    }

    /** All times of the page, like "26 08:00 late" */
    private function times(): array
    {
        return $this->page('slots')->map(fn ($slot) => $slot->at->format('d H:i').' '.$slot->state)->all();
    }

    private function take(array $more = [])
    {
        return $this->post(route('dose.store', $this->person), ['slot' => 'morning', 'date' => '2026-12-26', ...$more]);
    }

    #[DataProvider('clock')]
    public function test_the_state_changes_with_the_clock(string $time, array $states): void
    {
        $this->medicine();
        $this->clockIs($time);

        $this->assertSame($states, $this->times());
    }

    /** After midnight the last night can still be marked for three hours. */
    public static function clock(): array
    {
        return [
            ['07:14', ['26 08:00 later', '26 22:00 later']], ['07:15', ['26 08:00 due', '26 22:00 later']], ['09:00', ['26 08:00 due', '26 22:00 later']],
            ['09:01', ['26 08:00 late', '26 22:00 later']], ['21:30', ['26 08:00 late', '26 22:00 due']],
            ['2026-12-27 00:10', ['26 22:00 late', '27 08:00 later', '27 22:00 later']], ['2026-12-27 01:10', ['27 08:00 later', '27 22:00 later']],
        ];
    }

    /** One of two was taken before. The next tap marks the rest, and Undo takes back only what this tap has marked. */
    public function test_one_tap_marks_everything_of_that_time_and_undo_takes_it_back(): void
    {
        [$metformin, $calcium] = [$this->medicine(), $this->medicine(['name' => 'Calcium'])];
        $this->take(['medicine' => $metformin->id]);
        $this->assertSame('26 08:00 late', $this->times()[0]);

        $undo = $this->take()->assertSessionHas('done')->getSession()->get('undo');
        $this->assertSame('26 08:00 done', $this->times()[0]);
        $this->assertSame([$metformin->id, $calcium->id], Dose::where('marked_by', $this->person->owner_id)->pluck('medicine_id')->all());

        $this->delete($undo)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([$metformin->id], Dose::pluck('medicine_id')->all());
    }

    #[DataProvider('stocks')]
    public function test_the_stock_goes_down_and_comes_back(?float $before, float $tablets, ?float $after): void
    {
        $medicine = $this->medicine(['stock' => $before, 'morning' => $tablets]);
        $this->take();
        $this->take();                                       // the second tap changes nothing
        $this->assertSame($after, $medicine->refresh()->stock);

        $this->delete(route('dose.destroy', [$this->person, 'slot' => 'morning', 'date' => '2026-12-26']));
        $this->assertSame([$before, 0], [$medicine->refresh()->stock, Dose::count()]);
    }

    public static function stocks(): array
    {
        return ['one' => [20, 1, 19], 'a half' => [3, 0.5, 2.5], 'less than one is left' => [0.5, 1, 0], 'nobody counts' => [null, 1, null]];
    }

    public function test_only_what_is_in_the_plan_of_today_and_yesterday_can_be_marked(): void
    {
        $this->medicine();
        $other = $this->medicine(person: $this->profileMadeBy($this->person->owner));

        $this->take(['date' => '2026-12-24'])->assertSessionHasErrors('date');
        $this->take(['date' => '2026-12-27'])->assertSessionHasErrors('date');
        $this->take(['slot' => 'midnight'])->assertSessionHasErrors('slot');
        $this->take(['slot' => 'noon'])->assertNotFound();
        $this->take(['medicine' => $other->id])->assertNotFound();
        $this->take(['date' => '2026-12-25', 'slot' => 'night'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('doses', 1);
    }

    public function test_the_week_has_seven_days_and_the_oldest_comes_first(): void
    {
        $this->taken($this->medicine(), 'morning', '2026-12-25');
        $this->pressure(more: ['taken_at' => '2026-12-24 23:59']);

        $week = $this->page('week');
        $this->assertSame(range(20, 26), $week->map(fn ($day) => $day->day->day)->all());
        $this->assertSame([false, false, false, false, true, false, false], $week->pluck('bp')->all());
        $this->assertSame(['morning' => 'done', 'night' => 'missed'], $week[5]->slots->map->state->all());
    }

    /** The dose of tonight does not count against anyone. */
    public function test_the_score_is_100_when_everything_was_done(): void
    {
        $this->taken($this->medicine(['starts_at' => today()]));
        collect([0, 1, 2])->each(fn ($days) => $this->pressure(more: ['taken_at' => now()->subDays($days)]));

        $this->assertSame(100, $this->page('score')['score']);
    }

    /** Half of the medicines (25 points), one of three days measured (10), one of three pressures below the target and not too low (7) */
    public function test_missed_doses_and_bad_pressures_lower_the_score(): void
    {
        $this->taken($this->medicine(['starts_at' => '2026-12-25', 'night' => 0]));
        collect([[150, 95], [118, 76], [84, 55]])->each(fn ($bp) => $this->pressure(...$bp));

        $this->assertSame(['score' => 42, 'parts' => ['medicine' => 50, 'measure' => 33, 'target' => 33]], $this->page('score'));
    }

    public function test_a_warning_comes_when_a_week_of_tablets_is_left(): void
    {
        $this->medicine(['name' => 'Enough', 'stock' => 16]);
        $this->medicine(['name' => 'Nearly empty', 'stock' => 14]);
        $this->medicine(['name' => 'Weekly', 'stock' => 4, 'every' => 7]);
        $this->medicine(['name' => 'Stopped', 'stock' => 2, 'stopped_at' => now()]);
        $this->medicine(['name' => 'Enough for the course', 'stock' => 10, 'ends_at' => '2026-12-31']);

        $this->assertSame(['Nearly empty'], $this->page('buy')->pluck('medicine.name')->all());
    }

    public function test_the_page_shows_what_to_measure_again_the_answer_of_a_doctor_and_the_family(): void
    {
        $this->clockIs('11:50');
        $sugar = $this->sugar(3.5);                          // has to be measured again before the pressure
        $this->clockIs('12:00');
        $this->pressure(150, 95);
        $this->checkup($this->doctor(), ['status' => 'answered', 'advice' => 'Eat less salt.', 'answered_at' => now()]);
        $this->medicine(person: $father = $this->profileMadeBy($this->person->owner));
        $this->profileOf($this->member('Stranger'));

        $page = $this->get(route('today', $this->person))->assertOk()->assertSee('Eat less salt.');
        $this->assertTrue($sugar->is($page->viewData('again')));
        $family = $page->viewData('family')->map(fn ($row) => [$row->person->id, $row->taken, $row->total, $row->late]);
        $this->assertSame([[$father->id, 0, 2, true]], $family->values()->all());
    }

    public function test_a_new_profile_has_no_score_and_shows_the_first_steps_until_they_are_done(): void
    {
        $done = fn () => $this->page('steps')->pluck('done')->all();
        $this->assertSame([null, [false, false, false]], [$this->page('score'), $done()]);

        $this->medicine();
        $this->pressure();
        $this->person->contacts()->create(['name' => 'Rafi', 'phone' => '01712345678']);
        $this->assertSame([true, true, false], $done());     // one phone number is not enough
        $this->person->contacts()->create(['name' => 'Mitu', 'phone' => '01812345678']);
        $this->assertSame([], $done());
    }

    /** Nobody has to remind himself. Someone who may only see gets no buttons to write. */
    public function test_a_helper_can_send_a_reminder_for_a_late_dose(): void
    {
        $this->medicine();
        [$page, $write] = [route('today', $this->person), route('reading.create', $this->person)];

        $this->get($page)->assertDontSee('https://wa.me/', false)->assertSee($write);
        $this->logInAs($this->helperOf($this->person, 'view'))->get($page)->assertSee('https://wa.me/', false)->assertDontSee($write);
    }
}
