<?php

namespace Tests\Feature;

use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The easy screen: the Today page for somebody who does not read much. One tablet at 8:00 and one at 22:00. */
class EasyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->person->owner->update(['easy' => true]);
        $this->logInAs($this->person->owner);
    }

    private function page()
    {
        return $this->get(route('today', $this->person))->assertOk()->assertViewIs('people.easy');
    }

    public function test_one_button_marks_the_medicine_of_now_and_then_the_next_one_is_shown(): void
    {
        $this->clockIs('08:05');
        $this->medicine();
        $this->page()->assertSeeInOrder(['Saturday', '26 December', 'Morning medicine', 'Metformin 500 mg', 'I took it', 'Write pressure', 'Call for help', 'Show everything']);

        $this->post(route('dose.store', $this->person), ['slot' => 'morning', 'date' => '2026-12-26'])->assertRedirect(route('today', $this->person));
        $this->page()->assertDontSee('I took it')->assertSeeInOrder(['Next medicine', '10:00 PM', 'Metformin 500 mg']);
    }

    #[DataProvider('clock')]
    public function test_it_knows_what_is_open_and_what_comes_next(string $time, array $open, string $next): void
    {
        $this->medicine();
        $this->clockIs($time);
        $page = $this->page();

        $this->assertSame($open, $page->viewData('open')->map(fn ($slot) => $slot->at->format('d H:i').' '.$slot->state)->values()->all());
        $this->assertSame($next, $page->viewData('next')->at->format('d H:i'));
    }

    /** What is due right now stands above a late one. */
    public static function clock(): array
    {
        return [
            ['07:14', [], '26 08:00'], ['08:00', ['26 08:00 due'], '26 22:00'], ['12:00', ['26 08:00 late'], '26 22:00'],
            ['21:30', ['26 22:00 due', '26 08:00 late'], '27 08:00'], ['2026-12-27 00:10', ['26 22:00 late'], '27 08:00'],
        ];
    }

    public function test_the_last_pressure_is_told_without_the_stage(): void
    {
        $this->pressure(152, 96);
        $this->page()->assertSee('High pressure')->assertDontSee('stage')->assertSee('last is-high2', false)->assertSee('data-again', false);
    }

    public function test_the_first_number_of_the_family_is_one_tap_away(): void
    {
        $this->page()->assertDontSee('href="tel:', false)->assertSee(route('emergency', $this->person));
        $this->person->contacts()->create(['name' => 'Rafi', 'phone' => '+880 1712-345678']);
        $this->page()->assertSee('Call Rafi')->assertSee('href="tel:+8801712345678"', false);
    }

    public function test_show_everything_opens_the_usual_page_and_there_is_a_way_back(): void
    {
        $this->page()->assertSee(route('today', [$this->person, 'full' => 1]));
        $this->get(route('today', [$this->person, 'full' => 1]))->assertOk()->assertViewIs('people.today')->assertSee('Easy screen');
    }

    /** It belongs to the account. A helper keeps the usual page, and who may only look gets nothing to write. */
    public function test_the_others_in_the_family_are_not_changed_by_it(): void
    {
        $this->clockIs('08:05');
        $this->medicine();
        [$rafi, $mitu] = [$this->helperOf($this->person, 'manage'), $this->helperOf($this->person, 'view')];
        $mitu->update(['easy' => true]);

        $this->logInAs($mitu)->page()->assertDontSee(route('reading.create', $this->person))->assertDontSee('I took it')->assertSee('Call for help');
        $this->logInAs($rafi)->get(route('today', $this->person))->assertOk()->assertViewIs('people.today')->assertDontSee('Easy screen');
    }
}
