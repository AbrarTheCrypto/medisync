<?php

namespace Tests;

use App\Models\Checkup;
use App\Models\Doctor;
use App\Models\Medicine;
use App\Models\Person;
use App\Models\Reading;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;

/**
 * Every test starts on the same Saturday at noon. Arif is logged in, and $this->person is his own profile.
 * The helpers below make other users, a medicine, a reading and so on. After each test the tables are empty again.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected Person $person;

    protected function setUp(): void
    {
        parent::setUp();

        $this->clockIs('12:00');
        app()->setLocale('en');                              // the first language of the app is Bangla, the tests read the English texts
        Http::preventStrayRequests();                        // no test may call a real server
        Storage::fake('local');                              // and no test leaves files behind
        Sleep::fake();                                       // a failed log in takes one second on the real site
        $this->person = $this->profileOf($this->member('Arif'));
        $this->logInAs($this->person->owner);
    }

    /** clockIs('08:00') or, for another day, clockIs('2026-12-27 00:30') */
    protected function clockIs(string $time): void
    {
        Carbon::setTestNow(str_contains($time, '-') ? $time : '2026-12-26 '.$time);
    }

    /** Log in with an empty session, like another person at another phone. */
    protected function logInAs(User $user): static
    {
        return $this->flushSession()->actingAs($user->fresh());
    }

    /** Somebody who has pressed "Use it now" and has no account. */
    protected function asTemporary(): User
    {
        $this->asGuest()->post(route('start'))->assertRedirect(route('app'));

        return $this->logInAs(auth()->user())->app['auth']->user();
    }

    /** Like a browser that was never here. */
    protected function asGuest(): static
    {
        $this->app['auth']->forgetGuards();

        return $this->flushSession();
    }

    protected function user(string $role, string $name = 'Somebody'): User
    {
        $user = new User(['name' => $name, 'email' => Str::lower(Str::random(12)).'@example.com', 'password' => 'secret123']);
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    protected function member(string $name = 'Somebody'): User
    {
        return $this->user('member', $name);
    }

    /** A profile that belongs to this user. */
    protected function profileOf(User $owner, array $more = []): Person
    {
        return $this->profileMadeBy($owner, ['owner_id' => $owner->id, 'name' => $owner->name, 'relation' => 'Me', ...$more]);
    }

    /** A profile for someone who has no account yet. The maker looks after it. */
    protected function profileMadeBy(User $maker, array $more = []): Person
    {
        $person = (new Person)->forceFill(['created_by' => $maker->id, 'name' => 'Abba', 'relation' => 'Father', ...$more]);
        $person->save();

        return $person->refresh();
    }

    /** A new user who may 'view' or 'manage' this profile. */
    protected function helperOf(Person $person, string $level): User
    {
        $helper = $this->member();
        $person->accesses()->create(['user_id' => $helper->id, 'level' => $level]);

        return $helper;
    }

    /** One tablet in the morning and one at night, since ten days. */
    protected function medicine(array $more = [], ?Person $person = null): Medicine
    {
        return ($person ?? $this->person)->medicines()->create([
            'name' => 'Metformin 500 mg', 'morning' => 1, 'noon' => 0, 'evening' => 0, 'night' => 1, 'starts_at' => today()->subDays(10), ...$more,
        ])->refresh();
    }

    /** Somebody has marked this medicine as taken. */
    protected function taken(Medicine $medicine, string $slot = 'morning', string $date = '2026-12-26'): Medicine
    {
        $medicine->doses()->create(['person_id' => $medicine->person_id, 'slot' => $slot, 'date' => $date]);

        return $medicine;
    }

    protected function pressure(int $systolic = 118, int $diastolic = 76, array $more = [], ?Person $person = null): Reading
    {
        return ($person ?? $this->person)->readings()->create([
            'type' => 'bp', 'systolic' => $systolic, 'diastolic' => $diastolic, 'taken_at' => now(), ...$more,
        ])->refresh();
    }

    protected function sugar(float $value): Reading
    {
        return $this->person->readings()->create(['type' => 'sugar', 'value' => $value, 'context' => 'fasting', 'taken_at' => now()])->refresh();
    }

    protected function doctor(string $status = 'verified'): Doctor
    {
        $doctor = new Doctor(['bmdc_no' => 'A-12345', 'specialty' => 'Heart', 'hospital' => 'Shapla Hospital', 'district' => 'Dhaka']);
        $doctor->forceFill(['user_id' => $this->user('doctor', 'Dr. Farhana Islam')->id, 'status' => $status])->save();

        return $doctor->refresh();
    }

    /** A question to a doctor that waits for an answer. */
    protected function checkup(Doctor $doctor, array $more = [], ?Person $person = null): Checkup
    {
        $person ??= $this->person;

        return $person->checkups()->create([
            'doctor_id' => $doctor->id, 'asked_by' => $person->created_by, 'question' => 'Is the medicine working?', 'status' => 'sent', ...$more,
        ])->refresh();
    }
}
