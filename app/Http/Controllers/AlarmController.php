<?php

namespace App\Http\Controllers;

use App\Models\Person;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** One alarm for each time of day, not one for each medicine: "Abba: night medicine 💊" */
class AlarmController extends Controller
{
    public function index(Request $request, Person $person)
    {
        return view('alarms', ['person' => $person, 'alarms' => $this->alarms($request, $person)]);
    }

    /** Change the four times. Alarms, the Today page and the score follow. */
    public function update(Request $request, Person $person)
    {
        $person->update($request->validate([
            'morning_time' => ['required', 'date_format:H:i', 'after_or_equal:04:00', 'before:12:00'],
            'noon_time' => ['required', 'date_format:H:i', 'after_or_equal:12:00', 'before:16:00'],
            'evening_time' => ['required', 'date_format:H:i', 'after_or_equal:16:00', 'before:20:00'],
            'night_time' => ['required', 'date_format:H:i', 'after_or_equal:20:00', 'before_or_equal:23:59'],
        ]));

        return back()->with('done', __('Times saved. Set the alarms again so the clock matches.'));
    }

    /** A calendar file with one reminder for each time of day. */
    public function calendar(Request $request, Person $person)
    {
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//'.config('app.name').'//EN'];

        foreach ($this->alarms($request, $person) as $alarm) {
            $label = str_replace(['\\', ',', ';'], ['\\\\', '\,', '\;'], Str::squish($alarm->label));

            array_push($lines,
                'BEGIN:VEVENT',
                'UID:'.$person->id.'-'.$alarm->slot.'@'.$request->getHost(),
                'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'),
                'DTSTART;TZID=Asia/Dhaka:'.$alarm->at->format('Ymd\THis'),
                'DURATION:PT15M',
                $alarm->rule,
                'SUMMARY:'.$label,
                'BEGIN:VALARM', 'ACTION:DISPLAY', 'DESCRIPTION:'.$label, 'TRIGGER:PT0M', 'END:VALARM',
                'END:VEVENT',
            );
        }

        $lines[] = 'END:VCALENDAR';

        return response(implode("\r\n", $lines)."\r\n", 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="medicine-times.ics"',
        ]);
    }

    private function alarms(Request $request, Person $person): Collection
    {
        $name = $person->owner_id === $request->user()->id ? '' : $person->shortName().': ';
        $alarms = collect();

        foreach (Person::SLOTS as $slot) {
            $medicines = $person->currentMedicines()->filter(fn ($medicine) => $medicine->{$slot} > 0);

            if ($medicines->isEmpty()) {
                continue;
            }

            // Only a weekly medicine at this time: ring once a week. As soon as there are others: every day.
            $rhythms = $medicines->unique(fn ($medicine) => $medicine->every.' '.$medicine->nextDay()->toDateString());
            $every = $rhythms->count() === 1 ? $medicines->first()->every : 1;
            $day = $every === 1 ? today() : $medicines->first()->nextDay();
            $at = $day->setTimeFromTimeString($person->timeOf($slot));

            if ($at->isPast()) {
                $at->addDays($every);
            }

            // When all medicines of this time have an end, the alarm ends with the last of them.
            $end = $medicines->contains('ends_at', null) ? null : $medicines->max('ends_at');

            if ($end && $at->gte($end)) {
                continue;                                    // the last tablet of this time was taken already
            }

            $alarms->push((object) [
                'slot' => $slot,
                'every' => $every,
                'at' => $at,
                'label' => Str::limit($name.__("$slot medicine").' 💊', 60, ''),
                // How a calendar writes "every 7 days until 2 January"
                'rule' => 'RRULE:FREQ=DAILY;INTERVAL='.$every.($end ? ';UNTIL='.$end->copy()->utc()->format('Ymd\THis\Z') : ''),
            ]);
        }

        return $alarms;
    }
}
