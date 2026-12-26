<?php

namespace App\Support;

use App\Models\Checkup;
use App\Models\Doctor;
use App\Models\Person;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Three invented doctors, so that a new site is not empty. No person writes their answers: the app does it at once,
 * from the last measurement and the rules in resources/steps.php, and every page says so.
 * When real doctors are there: SAMPLE_DOCTORS=false, and at the next start of the server they are gone.
 */
class SampleDoctors
{
    /** Stands where a real doctor has the photo of the certificate. */
    public const MARK = 'sample';

    private const DOCTORS = [
        'DEMO-101' => ['Farhana Islam', 'female', 'Heart', 'Shapla Hospital (demo)', 'Dhaka'],
        'DEMO-102' => ['Sajid Karim', 'male', 'Medicine', 'Doyel Hospital (demo)', 'Cumilla'],
        'DEMO-103' => ['Nusrat Jahan', 'female', 'Diabetes', 'Palash Clinic (demo)', 'Sylhet'],
    ];

    /** Makes the doctors who are missing. */
    public static function add(): void
    {
        foreach (self::DOCTORS as $number => [$name, , $specialty, $hospital, $district]) {
            if (self::all()->where('bmdc_no', $number)->exists()) {
                continue;
            }

            $user = new User(['name' => $name, 'email' => "$number@sample.invalid", 'password' => Str::random(60)]);      // nobody can log in
            $user->forceFill(['role' => 'doctor'])->save();

            $doctor = new Doctor(['bmdc_no' => $number, 'specialty' => $specialty, 'hospital' => $hospital, 'district' => $district, 'certificate' => self::MARK]);
            $doctor->forceFill(['user_id' => $user->id, 'status' => 'verified'])->save();
        }
    }

    /** Removes them, and everything that they "said". */
    public static function remove(): void
    {
        Checkup::whereIn('doctor_id', self::all()->select('id'))->delete();
        User::whereIn('id', self::all()->pluck('user_id'))->delete();
    }

    /** The doctor for pressure is of the kind Heart, the one for sugar of the kind Diabetes. Null: there is none, or the admin has stopped the account. */
    public static function of(string $specialty): ?Doctor
    {
        return self::all()->with('user')->where(['specialty' => $specialty, 'status' => 'verified'])->whereRelation('user', 'blocked_at', null)->first();
    }

    /** For the portrait */
    public static function face(Doctor $doctor): Person
    {
        return new Person(['sex' => self::DOCTORS[$doctor->bmdc_no][1] ?? null]);
    }

    /** What the doctor says to a pressure or a sugar. After a second measurement it is not "measure again" any more. */
    public static function says(Reading $reading): string
    {
        $texts = (require resource_path('sample-doctor.php'))[$reading->group()][isBangla() ? 'bn' : 'en'];

        return $reading->firstTry() ? $texts[1] ?? $texts[0] : $texts[0];
    }

    /** The answer to a question: a word of danger comes first, then the last measurement and what helps at home. */
    public static function answer(Doctor $doctor, Person $person, string $question): string
    {
        if (FirstAid::topicFor($question)) {
            return __('This can be an emergency. Do not wait for an answer here, call 999 now.');
        }

        $about = match (true) {
            preg_match('/sugar|diabet|insulin|সুগার|বেটিস|ইনসুলিন|চিনি/iu', $question) === 1 => 'sugar',
            preg_match('/pressure|প্রেশার/iu', $question) === 1 => 'bp',
            default => $doctor->specialty === 'Diabetes' ? 'sugar' : 'bp',
        };
        $reading = $person->readings()->where('type', $about)->first();

        if (! $reading) {
            return $about === 'bp' ? __('There is no pressure in the report yet. Measure first, write it down here and ask again.')
                : __('There is no sugar in the report yet. Measure first, write it down here and ask again.');
        }

        $steps = $reading->steps();
        $value = $about === 'bp' ? __('The last pressure is :value', ['value' => num($reading->systolic.'/'.$reading->diastolic)])
            : __('The last sugar is :value', ['value' => num($reading->value)]);

        return implode(' ', [
            $value.' ('.nearDay($reading->taken_at).', '.clock($reading->taken_at).'): '.$steps->title.(isBangla() ? '।' : '.'),
            ...($steps->call ? [self::says($reading)] : [...$steps->home, $steps->later]),
            __('Do not change a medicine because of this answer, your own doctor decides that.'),
        ]);
    }

    /** Not the doctors of the practice rooms: there a visitor plays the doctor and answers. */
    private static function all()
    {
        return Doctor::where('certificate', self::MARK)->whereRelation('user', 'demo_room', null);
    }
}
