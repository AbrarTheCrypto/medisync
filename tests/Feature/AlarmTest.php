<?php

namespace Tests\Feature;

use App\Models\Person;
use Tests\TestCase;

/** One alarm for each time of day, with the name of the person, on the page and in the calendar file. */
class AlarmTest extends TestCase
{
    /** All alarms of the page, like "27 08:00 Father: Morning medicine 💊, every 1" */
    private function alarms(Person $person): array
    {
        return $this->get(route('alarms', $person))->assertOk()->viewData('alarms')
            ->map(fn ($alarm) => $alarm->at->format('d H:i').' '.$alarm->label.', every '.$alarm->every)->all();
    }

    public function test_many_medicines_at_the_same_time_have_one_alarm_with_a_name(): void
    {
        $this->medicine(person: $father = $this->profileMadeBy($this->person->owner));
        $this->medicine(['name' => 'Calcium'], $father);
        $this->medicine(['night' => 0]);

        $this->assertSame(['27 08:00 Father: Morning medicine 💊, every 1', '26 22:00 Father: Night medicine 💊, every 1'], $this->alarms($father));
        $this->assertSame(['27 08:00 Morning medicine 💊, every 1'], $this->alarms($this->person));               // the own alarm needs no name
    }

    /** Sixty letters fit into a name, but on the screen of a phone the alarm has to say which medicine it is. */
    public function test_a_long_name_leaves_room_for_the_words_of_the_alarm(): void
    {
        $this->medicine(person: $uncle = $this->profileMadeBy($this->person->owner, ['name' => 'Muhammad Abdullahil Kafi Chowdhury Bhuiyan Talukder Sikder A', 'relation' => 'Other']));

        $this->assertSame(['27 08:00 Muhammad Abdullahil Kafi: Morning medicine 💊, every 1', '26 22:00 Muhammad Abdullahil Kafi: Night medicine 💊, every 1'], $this->alarms($uncle));
    }

    public function test_an_alarm_is_weekly_only_when_no_other_medicine_is_at_that_time(): void
    {
        $this->medicine(['morning' => 0, 'every' => 7, 'starts_at' => '2026-12-26']);
        $this->assertSame(['26 22:00 Night medicine 💊, every 7'], $this->alarms($this->person));

        foreach ([['every' => 7, 'starts_at' => '2026-12-28'], ['every' => 1, 'starts_at' => '2026-12-26']] as $rhythm) {
            $other = $this->medicine(['name' => 'Vitamin D3', 'morning' => 0, ...$rhythm]);
            $this->assertSame(['26 22:00 Night medicine 💊, every 1'], $this->alarms($this->person->fresh()));
            $other->delete();
        }
    }

    public function test_the_alarms_follow_the_times_of_the_family(): void
    {
        $this->medicine();
        $change = fn (string $field, string $time) => $this->put(route('alarms.update', $this->person), [
            'morning_time' => '08:00', 'noon_time' => '14:00', 'evening_time' => '18:00', 'night_time' => '22:00', $field => $time,
        ]);

        foreach (['morning_time' => '03:59', 'noon_time' => '16:00', 'evening_time' => '15:59', 'night_time' => '19:59'] as $field => $wrong) {
            $change($field, $wrong)->assertSessionHasErrors($field);
        }
        $change('morning_time', '12:00')->assertSessionHasErrors('morning_time');
        $change('morning_time', '8 am')->assertSessionHasErrors('morning_time');
        $change('night_time', '21:45')->assertSessionHasNoErrors();
        $this->assertSame('26 21:45 Night medicine 💊, every 1', $this->alarms($this->person)[1]);
    }

    /** A comma, a semicolon and a backslash have a meaning in this file, so they get a backslash in front. */
    public function test_the_calendar_file_has_one_reminder_for_each_alarm(): void
    {
        $karim = $this->profileMadeBy($this->person->owner, ['name' => 'Karim, A; B\C', 'relation' => 'Other']);
        $this->medicine(person: $karim);
        $this->medicine(['name' => 'Vitamin D3', 'morning' => 0, 'noon' => 1, 'night' => 0, 'every' => 7, 'starts_at' => '2026-12-25'], $karim);

        $file = $this->get(route('alarms.calendar', $karim))->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->getContent();
        $lines = fn (string $word) => array_values(preg_grep("/^$word/", explode("\r\n", $file)));

        $this->assertStringStartsWith("BEGIN:VCALENDAR\r\n", $file);
        $this->assertStringEndsWith("\r\nEND:VCALENDAR\r\n", $file);
        $this->assertSame(array_map(fn ($at) => 'DTSTART;TZID=Asia/Dhaka:'.$at, ['20261227T080000', '20270101T140000', '20261226T220000']), $lines('DTSTART'));
        $this->assertSame(['RRULE:FREQ=DAILY;INTERVAL=1', 'RRULE:FREQ=DAILY;INTERVAL=7', 'RRULE:FREQ=DAILY;INTERVAL=1'], $lines('RRULE'));
        $this->assertSame('SUMMARY:Karim\, A\; B\\\\C: Morning medicine 💊', $lines('SUMMARY')[0]);
        $this->assertCount(3, array_unique($lines('UID')));
    }

    /** Two tablets, on the 26th and on the 2nd. The file writes the time of Greenwich, six hours earlier. */
    public function test_the_alarm_of_a_course_ends_with_its_last_tablet(): void
    {
        $this->medicine(['morning' => 0, 'every' => 7, 'starts_at' => '2026-12-26', 'ends_at' => '2027-01-09']);
        $file = $this->get(route('alarms.calendar', $this->person))->getContent();
        $this->assertStringContainsString("RRULE:FREQ=DAILY;INTERVAL=7;UNTIL=20270108T180000Z\r\n", $file);

        $this->clockIs('2027-01-03 08:00');
        $this->assertSame([], $this->alarms($this->person));
        $this->get(route('medicines', $this->person))->assertSee('Until 2 January')->assertDontSee('Next:');
    }

    /** The next line could be a command for the calendar. */
    public function test_a_line_break_in_a_name_does_not_end_the_line_in_the_calendar_file(): void
    {
        $karim = $this->profileMadeBy($this->person->owner, ['name' => "Karim\r\nEND:VCALENDAR", 'relation' => 'Other']);
        $this->medicine(person: $karim);

        $this->assertSame(1, substr_count($this->get(route('alarms.calendar', $karim))->getContent(), "\r\nEND:VCALENDAR"));
    }
}
