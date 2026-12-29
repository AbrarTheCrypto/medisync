<?php

namespace Tests\Feature;

use App\Models\Reading;
use App\Support\Chart;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Write, correct and show readings: the page with the answer, the averages, the file for Excel and JSON for a program. */
class ReadingTest extends TestCase
{
    private string $list;

    protected function setUp(): void
    {
        parent::setUp();

        $this->list = route('records', $this->person);
    }

    private function newest(): Reading
    {
        return Reading::latest('id')->first();
    }

    public function test_after_a_pressure_or_a_sugar_the_page_with_the_answer_opens(): void
    {
        $pressure = ['type' => 'bp', 'systolic' => '১২৮', 'diastolic' => 82, 'pulse' => 71, 'note' => 'After tea'];
        $this->post($this->list, $pressure)->assertRedirect("$this->list/{$this->newest()->id}");
        $this->post($this->list, ['type' => 'sugar', 'value' => 6.4, 'context' => 'fasting'])->assertRedirect("$this->list/{$this->newest()->id}");

        $this->assertDatabaseHas('readings', [
            'person_id' => $this->person->id, 'added_by' => $this->person->owner_id, 'type' => 'bp',
            'systolic' => 128, 'diastolic' => 82, 'pulse' => 71, 'note' => 'After tea', 'taken_at' => '2026-12-26 12:00:00',
        ]);
    }

    public function test_after_a_weight_or_a_symptom_the_list_opens_but_chest_pain_leads_to_first_aid(): void
    {
        $this->post($this->list, ['type' => 'weight', 'value' => 72.5])->assertRedirect("$this->list?type=weight");
        $this->post($this->list, ['type' => 'symptom', 'note' => 'Headache'])->assertRedirect("$this->list?type=symptom");
        $this->post($this->list, ['type' => 'symptom', 'note' => 'chest pain since morning'])->assertRedirect(route('first-aid.show', 'heart-attack'));
    }

    #[DataProvider('mistakes')]
    public function test_mistakes_are_refused(string $field, array $reading): void
    {
        $this->post($this->list, $reading)->assertSessionHasErrors($field);
        $this->postJson($this->list, $reading)->assertUnprocessable()->assertJsonValidationErrors($field);
    }

    public static function mistakes(): array
    {
        $bp = fn ($systolic, $diastolic, $more = []) => ['type' => 'bp', 'systolic' => $systolic, 'diastolic' => $diastolic, ...$more];

        return [
            'the wrong way round' => ['systolic', $bp(80, 120)], 'the same number twice' => ['systolic', $bp(100, 100)],
            'too high' => ['systolic', $bp(301, 80)], 'too low' => ['diastolic', $bp(120, 19)], 'letters' => ['systolic', $bp('high', 80)],
            'an impossible pulse' => ['pulse', $bp(120, 80, ['pulse' => 251])],
            'in the future' => ['taken_at', $bp(120, 80, ['taken_at' => '2026-12-26T12:06'])],
            'sugar in mg/dL' => ['value', ['type' => 'sugar', 'value' => 110]], 'a very light person' => ['value', ['type' => 'weight', 'value' => 1]],
            'a symptom without words' => ['note', ['type' => 'symptom', 'note' => '']], 'an unknown type' => ['type', ['type' => 'height', 'value' => 170]],
        ];
    }

    /** A meter shows 095, and the lower number was typed first. The second one has to hear what is wrong. */
    public function test_a_zero_in_front_of_a_number_does_not_matter(): void
    {
        $this->post($this->list, ['type' => 'bp', 'systolic' => '০৯৫', 'diastolic' => '060', 'pulse' => '070'])->assertSessionHasNoErrors();
        $this->assertSame([95, 60, 70], array_values($this->newest()->only('systolic', 'diastolic', 'pulse')));
        $this->post($this->list, ['type' => 'bp', 'systolic' => '080', 'diastolic' => '120'])
            ->assertSessionHasErrors(['systolic' => 'The upper number has to be higher than the lower one. Did they change places?']);
        $this->post($this->list, ['type' => 'sugar', 'value' => '06.4'])->assertSessionHasNoErrors();
        $this->assertSame(6.4, $this->newest()->value);
    }

    /** On a bad line the answer gets lost, and somebody presses "Save" again. Nobody measures twice within a minute. */
    public function test_the_same_form_twice_is_saved_once(): void
    {
        $pressure = ['type' => 'bp', 'systolic' => 132, 'diastolic' => 84, 'pulse' => '', 'context' => 'left'];
        $this->post($this->list, $pressure);
        $this->clockIs('12:00:40');
        $this->post($this->list, $pressure)->assertRedirect("$this->list/{$this->newest()->id}");
        $this->assertDatabaseCount('readings', 1);

        $this->post($this->list, [...$pressure, 'diastolic' => 85]);                                  // corrected
        $this->post($this->list, [...$pressure, 'taken_at' => '2026-12-25T08:00']);                   // copied from the memory of the meter
        $this->post($this->list, [...$pressure, 'taken_at' => '2026-12-24T08:00']);
        $this->clockIs('12:01');
        $this->post($this->list, $pressure);                                                          // measured again, by chance the same
        $this->assertDatabaseCount('readings', 5);
    }

    /** The clock of a phone can be a few minutes fast, then "now" is saved. 02:00 in Greenwich is 08:00 in Dhaka. */
    public function test_another_time_can_be_given(): void
    {
        foreach (['2026-12-25T21:15' => '25 21:15', '2026-12-26T12:04' => '26 12:00', '2026-12-26T02:00:00Z' => '26 08:00'] as $given => $saved) {
            $this->post($this->list, ['type' => 'weight', 'value' => 72, 'taken_at' => $given]);
            $this->assertSame($saved, $this->newest()->taken_at->format('d H:i'));
        }
    }

    public function test_every_group_has_a_page_that_says_what_to_do(): void
    {
        $pressures = [[85, 55], [118, 76], [125, 76], [132, 84], [150, 95], [190, 100]];
        collect($pressures)->each(fn ($bp, $days) => $this->pressure(...$bp, more: ['taken_at' => now()->subDays($days)]));
        collect([2.5, 3.5, 6.0, 9.0, 15.0, 20.0])->each(fn ($value) => $this->sugar($value));
        $this->assertCount(12, Reading::all()->map->group()->unique());

        foreach (Reading::all() as $reading) {
            $steps = $reading->steps();
            $this->get("$this->list/$reading->id")->assertOk()->assertSee([$steps->title, ...$steps->now, ...$steps->dont, ...$steps->danger, $steps->later]);
        }

        $names = ['Dangerously high', 'Very high', 'High', 'In the target', 'Low', 'Dangerously low'];
        $this->get("$this->list?type=sugar")->assertSeeInOrder($names);                  // the newest first
        $fast = $this->pressure(118, 76, ['pulse' => 130]);
        $this->get("$this->list/$fast->id")->assertSee('The pulse is 130');
    }

    /** Pairs of warning notes (js/app.js). Three of them and a red page are for the numbers that mean 999. */
    public function test_a_dangerous_number_warns_and_all_others_do_not(): void
    {
        $warnings = [[190, 100, 3], [152, 96, 1], [134, 84, 0], [125, 76, 0], [118, 76, 0], [85, 55, 0], [2.5, null, 3], [3.5, null, 1], [6.0, null, 0], [12.0, null, 0], [15.0, null, 1], [20.0, null, 3]];

        foreach ($warnings as [$number, $lower, $pairs]) {
            $reading = $lower ? $this->pressure($number, $lower) : $this->sugar($number);
            $page = $this->get("$this->list/$reading->id")->assertOk()->assertSee('data-alert="'.$pairs.'"', false);
            $this->assertSame($pairs === 3, str_contains($page->getContent(), 'answer urgent'), "$number");
        }
    }

    /** js/app.js looks for this mark and puts the focus there. */
    public function test_the_form_comes_back_with_the_wrong_box_marked(): void
    {
        $form = route('reading.create', $this->person);
        foreach ([['type' => 'bp', 'systolic' => 80, 'diastolic' => 120], ['type' => 'sugar', 'value' => 110], ['type' => 'symptom', 'note' => '']] as $mistake) {
            $this->followingRedirects()->from("$form?type={$mistake['type']}")->post($this->list, $mistake)->assertOk()->assertSee('data-swap="page"', false)->assertSee('aria-invalid="true"', false);
        }
    }

    public function test_a_very_high_pressure_is_measured_again_after_some_minutes(): void
    {
        $reading = $this->pressure(190, 100);
        $at = now()->addMinutes($reading->steps()->again);
        $this->assertEquals($at, $reading->measureAgainAt());

        $this->get("$this->list/$reading->id")->assertSee('data-again="'.$at->timestamp.'"', false);
        $this->logInAs($this->helperOf($this->person, 'view'))->get("$this->list/$reading->id")->assertOk()->assertDontSee('data-again', false);

        $this->clockIs('18:00');                             // much later nobody is asked any more
        $this->assertNull($reading->measureAgainAt());
    }

    /** Two that are just as bad give an average. When the second one is worse, the good number before must not make it look harmless. */
    #[DataProvider('pairs')]
    public function test_the_second_pressure_within_an_hour_ends_the_waiting_or_not(array $first, array $second, bool $wait): void
    {
        $this->pressure(...$first, more: ['taken_at' => now()->subMinutes(5)]);
        $reading = $this->pressure(...$second);

        $page = $this->get("$this->list/$reading->id")->getContent();
        $this->assertSame([$wait, ! $wait], [$reading->measureAgainAt() !== null, str_contains($page, 'The average of both is')]);
    }

    public static function pairs(): array
    {
        return [
            'just as high' => [[190, 100], [184, 96], false], 'better, but still high' => [[190, 100], [150, 95], false],
            'much higher than before' => [[118, 76], [190, 125], true],
            'low twice' => [[85, 55], [84, 56], false], 'low after high' => [[190, 100], [85, 55], true],
        ];
    }

    public function test_of_two_pressures_in_the_same_minute_the_one_that_was_written_first_is_the_first(): void
    {
        [$first, $second] = [$this->pressure(190, 100), $this->pressure(184, 96)];

        $this->get("$this->list/$second->id")->assertSee('187/98');
        $this->assertLessThan(count($first->steps()->now), count($second->steps()->now));        // "sit down and wait" is said only once
    }

    /** Four hours after 21:30 everybody sleeps. */
    public function test_a_high_sugar_in_the_evening_wakes_nobody_up(): void
    {
        $this->assertNotNull($this->sugar(12)->measureAgainAt());
        $this->clockIs('21:30');
        $this->assertNull($this->sugar(12)->measureAgainAt());
    }

    public function test_only_the_numbers_of_a_reading_can_be_corrected(): void
    {
        $reading = $this->pressure(218, 82, ['added_by' => $this->person->owner_id, 'taken_at' => '2026-12-25 08:00']);
        $this->put("$this->list/$reading->id", ['systolic' => 80, 'diastolic' => 120])->assertSessionHasErrors('systolic');
        $correct = ['systolic' => 128, 'diastolic' => 82, 'type' => 'weight', 'added_by' => 99, 'person_id' => 99];
        $this->put("$this->list/$reading->id", $correct)->assertRedirect("$this->list?type=bp");

        $this->assertDatabaseHas('readings', [
            'systolic' => 128, 'type' => 'bp', 'added_by' => $this->person->owner_id, 'person_id' => $this->person->id, 'taken_at' => '2026-12-25 08:00:00',
        ]);
    }

    public function test_the_report_has_the_averages_and_the_most_dangerous_reading(): void
    {
        $this->assertNull($this->get(route('report', $this->person))->viewData('report')['average']);
        $this->pressure(250, 100, ['taken_at' => '2026-11-26 08:00']);                   // too long ago
        $this->pressure(110, 70, ['taken_at' => '2026-12-24 21:00']);                    // the only one below the target of 130/80
        $this->pressure(145, 125, ['taken_at' => '2026-12-25 08:00']);
        $this->pressure(130, 79, ['taken_at' => '2026-12-25 14:00']);                    // not in the morning and not in the evening
        $this->pressure(120, 80, ['taken_at' => '2026-12-25 21:00']);
        $this->pressure(165, 90, ['taken_at' => '2026-12-26 08:00']);

        $report = $this->get(route('report', $this->person))->assertOk()->viewData('report');
        $this->assertSame(['systolic' => 134, 'diastolic' => 89, 'count' => 5], $report['average']);
        $this->assertSame([155, 115, 1], [$report['morning']['systolic'], $report['evening']['systolic'], $report['atTarget']]);
        $this->assertSame('145/125', $report['highest']->inWords());
        $this->get($this->list)->assertOk()->assertViewHas('average', $report['average']);
    }

    public function test_the_chart_has_a_mark_for_each_reading_each_day_or_each_week(): void
    {
        foreach (['2026-12-26 08:00', '2026-12-26 11:00', '2026-12-25 08:00', '2026-12-25 21:00', '2026-12-10 08:00'] as $time) {
            $this->pressure(more: ['taken_at' => $time]);
        }

        $marks = fn (int $days) => count(Chart::pressure($this->person, $this->person->readings, $days));
        $this->assertSame([4, 3, 2], array_map($marks, [7, 30, 90]));
    }

    public function test_the_file_for_excel_has_all_readings_and_no_formula(): void
    {
        $this->pressure(128, 82, ['pulse' => 71, 'context' => 'left', 'taken_at' => '2026-12-25 08:15', 'note' => 'চায়ের পরে']);
        foreach (['=1+1', '+880', '-5', '@SUM(A1)', ' =2+2', '＝3+3', 'normal'] as $minutes => $note) {
            $this->person->readings()->create(['type' => 'symptom', 'note' => $note, 'taken_at' => now()->subMinutes($minutes)]);
        }

        $text = $this->get(route('records.export', $this->person))->assertOk()->streamedContent();
        $rows = array_map(fn ($line) => str_getcsv($line, escape: ''), explode("\n", trim($text)));
        $this->assertStringStartsWith("\u{FEFF}Date", $text);                 // Excel needs this sign to show Bangla letters
        $this->assertSame(["'=1+1", "'+880", "'-5", "'@SUM(A1)", "' =2+2", "'＝3+3", 'normal'], array_column(array_slice($rows, 1, 7), 8));
        $this->assertSame(['2026-12-25', '08:15', 'bp', '128', '82', '71', '', 'left', 'চায়ের পরে'], $rows[8]);
    }

    public function test_json_has_exactly_these_fields_and_never_the_account_of_the_writer(): void
    {
        $reading = $this->pressure(128, 82, ['pulse' => 70, 'taken_at' => '2026-12-26 08:15', 'added_by' => $this->person->owner_id]);
        $fields = [
            'id' => $reading->id, 'type' => 'bp', 'systolic' => 128, 'diastolic' => 82, 'pulse' => 70, 'value' => null, 'context' => null, 'note' => null,
            'taken_at' => '2026-12-26T08:15:00+06:00', 'group' => 'high1', 'measure_again_at' => null,
        ];

        $this->getJson($this->list)->assertOk()->assertExactJson(['readings' => [$fields]]);
        $this->getJson("$this->list/$reading->id")->assertOk()->assertExactJson(['reading' => $fields]);
        $this->getJson("$this->list?type=sugar")->assertOk()->assertExactJson(['readings' => []]);
    }

    public function test_a_program_can_write_correct_and_remove_with_the_right_permission(): void
    {
        $this->postJson($this->list, ['type' => 'bp', 'systolic' => '190', 'diastolic' => '100'])->assertCreated()->assertJsonPath('reading.systolic', 190)
            ->assertJsonPath('reading.group', 'severe')->assertJsonPath('reading.measure_again_at', fn ($time) => $time !== null);
        $address = "$this->list/{$this->newest()->id}";
        $this->putJson($address, ['systolic' => 128, 'diastolic' => 82])->assertOk()->assertJsonPath('reading.systolic', 128);
        $this->deleteJson($address)->assertOk()->assertJsonStructure(['message']);
        $this->postJson($this->list, ['type' => 'sugar', 'value' => 6.4])->assertCreated()->assertJsonPath('reading.value', 6.4);
        $this->deleteJson("$this->list/{$this->newest()->id}");
        $this->assertDatabaseCount('readings', 0);

        $this->logInAs($this->helperOf($this->person, 'view'))->postJson($this->list)->assertForbidden();
        $this->asGuest()->getJson($this->list)->assertUnauthorized();
    }
}
