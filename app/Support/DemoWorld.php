<?php

namespace App\Support;

use App\Models\Checkup;
use App\Models\Decision;
use App\Models\Doctor;
use App\Models\Person;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Builds a private practice room with invented people, so anyone can try every role.
 * Rooms never see each other, and a room is deleted after a day.
 */
class DemoWorld
{
    public const ROLES = ['caregiver', 'parent', 'doctor', 'admin'];

    public const HOURS = 24;

    /** When there are more rooms than this, the oldest ones go first. One address can open 400 in an hour, so it can not push out all others. */
    public const ROOMS = 1000;

    private string $room;

    private string $password;

    /** Returns the room code. */
    public static function build(): string
    {
        self::clean();

        return DB::transaction(fn () => (new self)->fill());
    }

    /** The account behind one of the four demo buttons. */
    public static function account(string $room, string $role): ?User
    {
        return User::where('demo_room', $room)->where('email', "$role.$room@demo.invalid")->first();
    }

    /** Deleting the accounts deletes everything that belongs to them. */
    public static function clean(): int
    {
        $limit = now()->subHours(self::HOURS);
        $admins = User::whereNotNull('demo_room')->where('role', 'admin');       // one in every room, and as old as the room

        // With too many rooms, all that are older than the last one of the allowed number go too.
        $last = (clone $admins)->latest('id')->skip(self::ROOMS - 1)->first();

        if ($last) {
            $limit = $limit->max($last->created_at);
        }

        $rooms = $admins->where('created_at', '<', $limit)->pluck('demo_room');
        $old = User::whereIn('demo_room', $rooms);
        Doctor::whereIn('user_id', (clone $old)->select('id'))->pluck('certificate')->each(Certificate::remove(...));
        $gone = $old->delete();
        Decision::whereIn('demo_room', $rooms)->delete();    // the log does not belong to an account, so it would stay

        return $gone;
    }

    private function fill(): string
    {
        $this->room = Str::lower(Str::random(12));
        $this->password = Hash::make(Str::random(40), ['rounds' => 4]);      // nobody knows it, the buttons are the only way in

        // The family: the elder son looks after both parents, the father has his own account, the younger son may only look.
        $arif = $this->user('caregiver', __('Arif Rahman'), joined: 41);
        $karim = $this->user('parent', __('Karim Rahman'), joined: 39);
        $karim->update(['easy' => true]);                    // so that a visitor sees that screen too
        $tanvir = $this->user('brother', __('Tanvir Rahman'), joined: 21, seen: 9);
        $admin = $this->user('admin', __('Site admin'), 'admin');

        $family = new SampleFamily($arif);
        $father = $family->father($karim);
        $father->accesses()->create(['user_id' => $arif->id, 'level' => 'manage']);
        $father->accesses()->create(['user_id' => $tanvir->id, 'level' => 'view']);
        $father->forceFill(['card_code' => Str::random(24)])->save();
        $this->history($father, [
            [40, $arif, 'profile.created', null],
            [39, $karim, 'owner.joined', $karim->name],
            [39, $karim, 'access.manage', $arif->name],
            [21, $karim, 'access.view', $tanvir->name],
            [20, $arif, 'doctor.asked', __('Farhana Islam')],
            [12, $karim, 'card.on', null],
        ]);
        $this->history($family->mother(), [[35, $arif, 'profile.created', null]]);
        $family->son($arif);

        // Doctors: three were checked by the admin, one is waiting.
        $farhana = $this->doctor('doctor', __('Farhana Islam'), 'DEMO-101', 'Heart', __('Shapla Hospital (demo)'), 'Dhaka', 'verified', joined: 75);
        $sajid = $this->doctor('doctor2', __('Sajid Karim'), 'DEMO-102', 'Medicine', __('Doyel Hospital (demo)'), 'Cumilla', 'verified', joined: 59, seen: 3);
        $this->doctor('doctor3', __('Nusrat Jahan'), 'DEMO-103', 'Diabetes', __('Palash Clinic (demo)'), 'Sylhet', 'verified', joined: 14, seen: 2);
        $this->doctor('doctor4', __('Imran Chowdhury'), 'DEMO-104', 'Heart', __('Kamini Clinic (demo)'), 'Rajshahi', 'pending', joined: 2, seen: 1);

        $this->checkup($father, $farhana, $arif, __(SampleFamily::QUESTION), 480, 5, __(SampleFamily::ANSWER));

        // Other families, so that the doctor's desk is not empty.
        $again = __('Please measure twice a day for one week and send me the numbers again.');
        $this->patient('patient1', __('Rokeya Begum'), 1961, 'female', $farhana, __('She feels dizzy in the morning. Should we change the time of the medicine?'), 3, joined: 52);
        $this->patient('patient2', __('Abdul Jalil'), 1958, 'male', $farhana, __('His pressure goes up at night. What should we do?'), 30, 9, $again, joined: 45);
        $this->patient('patient3', __('Shirin Akter'), 1970, 'female', $sajid, __('Can she stop the medicine now that the pressure is normal?'), 140, 60, $again, joined: 38);
        $mizanur = $this->patient('patient4', __('Mizanur Hossain'), 1964, 'male', $sajid, __('How often should he measure?'), 200, joined: 33);

        // One complaint waits for the admin, another one and the other decisions are in his log.
        $slow = __('We waited five hours for the answer.');
        $this->complaint($sajid, $mizanur, __('He asked for money outside the app before answering.'), 1);
        $this->complaint($farhana, $arif, $slow, 20, 'dismissed');
        $this->decisions($admin, [
            [74, 'verified', __('Farhana Islam'), null],
            [58, 'verified', __('Sajid Karim'), null],
            [19, 'dismissed', __('Farhana Islam'), $slow],
            [13, 'rejected', __('Nusrat Jahan'), __('The number on the photo cannot be read.')],
            [12, 'verified', __('Nusrat Jahan'), null],
            [9, 'blocked', __('Abdul Jalil'), __('His phone was stolen.')],
            [7, 'unblocked', __('Abdul Jalil'), null],
        ]);

        $this->blood($arif);

        return $this->room;
    }

    /** Arif can give B+ and looks for O+ for his mother: one of two donors said yes. Another family needs his group. */
    private function blood(User $arif): void
    {
        $card = fn (User $user, string $group, string $phone, int $daysAgo) => $user->donor()->create([
            'blood_group' => $group, 'district' => 'Dhaka', 'phone' => $phone, 'last_given_on' => today()->subDays($daysAgo),
        ]);
        $need = fn (User $user, string $group, int $bags, string $hospital, int $days, string $phone, string $note) => $user->bloodRequests()->create([
            'blood_group' => $group, 'bags' => $bags, 'hospital' => $hospital, 'district' => 'Dhaka', 'needed_on' => today()->addDays($days), 'phone' => $phone, 'note' => $note,
        ]);

        $card($arif, 'B+', '01000000001', 160);
        $rakib = $card($this->user('donor1', __('Rakib Hasan')), 'O+', '01000000003', 200);
        $card($this->user('donor2', __('Sumaiya Akter')), 'O-', '01000000004', 130);

        $need($arif, 'O+', 1, __('Shapla Hospital (demo)'), 3, '01000000001', __('For my mother, an operation in the morning'))->answers()->create(['donor_id' => $rakib->id]);
        $need(self::account($this->room, 'patient3'), 'B+', 2, __('Doyel Hospital (demo)'), 1, '01000000005', __('For my husband, he lost a lot of blood'));
    }

    /** Joined and last seen: days ago. Only the admin joins right now, because his age is the age of the room. */
    private function user(string $key, string $name, string $role = 'member', int $joined = 0, int $seen = 0): User
    {
        $user = new User(['name' => $name, 'email' => "$key.{$this->room}@demo.invalid", 'password' => $this->password]);
        $user->forceFill(['role' => $role, 'demo_room' => $this->room, 'created_at' => now()->subDays($joined), 'seen_on' => today()->subDays($seen)])->save();

        return $user;
    }

    /** Lines of the history: days ago, who, what, detail */
    private function history(Person $person, array $lines): void
    {
        foreach ($lines as [$days, $user, $action, $detail]) {
            $line = $person->activities()->make(['user_id' => $user->id, 'action' => $action, 'detail' => $detail]);
            $line->forceFill(['created_at' => now()->subDays($days), 'updated_at' => now()->subDays($days)])->save();
        }
    }

    /** Lines of the log: days ago, what, about whom, why */
    private function decisions(User $admin, array $lines): void
    {
        foreach ($lines as [$days, $action, $about, $note]) {
            (new Decision)->forceFill([
                'admin_id' => $admin->id, 'demo_room' => $this->room, 'action' => $action, 'about' => $about, 'note' => $note, 'created_at' => now()->subDays($days),
            ])->save();
        }
    }

    private function complaint(Doctor $doctor, User $by, string $reason, int $daysAgo, string $status = 'open'): void
    {
        $doctor->complaints()->make(['user_id' => $by->id, 'reason' => $reason])
            ->forceFill(['status' => $status, 'created_at' => now()->subDays($daysAgo)])->save();
    }

    private function doctor(string $key, string $name, string $number, string $specialty, string $hospital, string $district, string $status, int $joined, int $seen = 0): Doctor
    {
        $doctor = new Doctor(['bmdc_no' => $number, 'specialty' => $specialty, 'hospital' => $hospital, 'district' => __($district), 'certificate' => 'sample']);
        $doctor->forceFill([
            'user_id' => $this->user($key, $name, 'doctor', $joined, $seen)->id, 'status' => $status,
            'created_at' => now()->subDays($joined), 'updated_at' => now()->subDays($joined),       // the papers came on the first day
        ])->save();

        return $doctor;
    }

    /** Asked some hours ago, answered after some hours (or not yet). */
    private function checkup(Person $person, Doctor $doctor, User $by, string $question, int $hoursAgo, ?int $answeredAfter = null, ?string $advice = null): void
    {
        $asked = now()->subHours($hoursAgo);

        (new Checkup)->forceFill([
            'person_id' => $person->id, 'doctor_id' => $doctor->id, 'asked_by' => $by->id, 'question' => $question, 'advice' => $advice,
            'status' => $advice ? 'answered' : 'sent',
            'seen_at' => $advice ? $asked->copy()->addHour() : null,
            'answered_at' => $advice ? $asked->copy()->addHours($answeredAfter) : null,
            'next_visit' => $advice ? today()->addDays(12) : null,
            'created_at' => $asked, 'updated_at' => $asked,
        ])->save();
    }

    private function patient(string $key, string $name, int $year, string $sex, Doctor $doctor, string $question, int $hoursAgo, ?int $answeredAfter = null, ?string $advice = null, int $joined = 0): User
    {
        $user = $this->user($key, $name, joined: $joined);
        $family = new SampleFamily($user);
        $person = $family->person($user, $name, 'Me', $year, $sex, 'A+', __('High blood pressure'), null);
        $family->medicine($person, 'Amlodipine 5 mg', [0, 0, 0, 1], 'after', 'round', 'white', 14);
        $family->pressure($person, 148, 92, 141, 88, 30);
        $family->doses($person, 85);
        $this->checkup($person, $doctor, $user, $question, $hoursAgo, $answeredAfter, $advice);

        return $user;
    }
}
