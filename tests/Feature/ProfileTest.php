<?php

namespace Tests\Feature;

use App\Http\Controllers\PersonController;
use App\Models\Person;
use App\Models\User;
use App\Support\DayPlan;
use Tests\TestCase;

/** A new profile, changing and deleting it, and the example family of a new account. */
class ProfileTest extends TestCase
{
    private function make(array $more = [])
    {
        return $this->post(route('person.store'), ['name' => 'Abba', 'relation' => 'Father', ...$more]);
    }

    private function change(array $more)
    {
        $profile = ['name' => 'Arif', 'relation' => 'Me', 'target_systolic' => 130, 'target_diastolic' => 80, ...$more];

        return $this->put(route('person.update', $this->person), $profile);
    }

    /** A new account, logged in. It starts with the example family. */
    private function register(): User
    {
        $this->asGuest()->post(route('register'), ['name' => 'New', 'email' => User::count().'@example.com', 'password' => 'secret123', 'role' => 'member']);

        return User::latest('id')->first();
    }

    public function test_one_account_can_not_make_endless_profiles(): void
    {
        // Arif already looks after his own profile. Fill up to one below the limit.
        $arif = $this->person->owner;
        for ($i = 2; $i < PersonController::MOST; $i++) {
            $this->profileMadeBy($arif);
        }

        // The last allowed profile still works, the one after it is refused and nothing is added.
        $this->make(['name' => 'Last one'])->assertRedirect();
        $full = Person::count();
        $this->make(['name' => 'Too many'])->assertSessionHasErrors('name');
        $this->assertSame($full, Person::count());
    }

    public function test_only_a_profile_for_myself_belongs_to_me(): void
    {
        $arif = $this->person->owner;
        $this->make(['relation' => 'Me'])->assertRedirect(route('today', Person::latest('id')->first()));
        $this->make(['birth_year' => '১৯৬০', 'owner_id' => $arif->id, 'created_by' => 99]);      // the form cannot choose an owner

        [$mine, $father] = Person::whereKeyNot($this->person->id)->get();
        $this->assertSame([$arif->id, null], [$mine->owner_id, $father->owner_id]);
        $this->assertSame(['owner', 66], [$father->levelFor($arif), $father->age()]);             // the son looks after it as long as the father has no account
        $this->assertSame(['profile.created'], $father->activities()->pluck('action')->all());
    }

    public function test_a_second_tap_makes_no_second_profile(): void
    {
        $first = $this->make(['conditions' => ''])->headers->get('Location');
        $this->make(['conditions' => ''])->assertRedirect($first);
        $this->make(['name' => 'Chacha', 'relation' => 'Other']);
        $this->assertSame(['Abba', 'Chacha'], Person::whereKeyNot($this->person->id)->pluck('name')->all());
    }

    public function test_mistakes_in_the_form_are_refused(): void
    {
        foreach (['name' => ['', str_repeat('a', 61)], 'relation' => ['Boss'], 'birth_year' => [2027, 1899], 'blood_group' => ['C+']] as $field => $wrong) {
            array_map(fn ($value) => $this->make([$field => $value])->assertSessionHasErrors($field), $wrong);
        }
    }

    public function test_only_a_new_target_is_written_into_the_history(): void
    {
        $this->change(['allergies' => 'Penicillin'])->assertRedirect(route('today', $this->person));
        $this->assertSame(['Penicillin', 0], [$this->person->refresh()->allergies, $this->person->activities()->count()]);

        $this->change(['target_systolic' => 100, 'target_diastolic' => 100])->assertSessionHasErrors('target_systolic');
        $this->change(['target_systolic' => 140, 'target_diastolic' => 90]);
        $this->assertSame(['target.changed' => '140/90'], $this->person->activities()->pluck('detail', 'action')->all());
    }

    public function test_a_profile_is_deleted_only_when_the_name_is_typed_again(): void
    {
        $this->pressure();
        $this->delete(route('person.destroy', $this->person), ['name_again' => 'nobody'])->assertSessionHasErrors('name_again');
        $this->delete(route('person.destroy', $this->person), ['name_again' => 'Arif'])->assertRedirect(route('app'));

        $this->assertDatabaseCount('people', 0);
        $this->assertDatabaseCount('readings', 0);
    }

    public function test_a_new_member_starts_with_an_invented_family_that_one_tap_removes(): void
    {
        [$other, $me] = [$this->register(), $this->register()];
        foreach ($me->people()->get() as $person) {
            $this->assertSame([true, $person->relation === 'Son' ? 5 : 4], [$person->is_sample, $person->medicines()->count()]);
            $this->get(route('today', $person))->assertOk()->assertSee(route('sample.destroy'));
        }

        $this->get(route('today', $me->people()->first()))->assertSee('The numbers are coming down well.');              // the answer of a doctor

        $own = $this->profileMadeBy($me);                    // the own profiles come first
        $this->assertSame(['Abba', 'Karim Rahman', 'Salma Rahman', 'Arif Rahman'], $me->people()->pluck('name')->all());
        $this->logInAs($me)->get(route('today', $own))->assertOk()->assertDontSee(route('sample.destroy'));

        $this->delete(route('sample.destroy'))->assertRedirect(route('app'));
        $this->assertSame([['Abba'], 3], [$me->people()->pluck('name')->all(), $other->people()->count()]);
    }

    /** Or "Remove the example" could delete a profile that belongs to someone else by then. */
    public function test_an_example_cannot_be_shared_and_a_profile_with_an_owner_is_never_removed(): void
    {
        $example = ($me = $this->register())->people()->first();
        $this->get(route('family', $example))->assertOk()->assertDontSee(route('invite.create', $example));
        $this->post(route('invite.create', $example), ['kind' => 'owner'])->assertForbidden();
        $this->post(route('invite.create', $example), ['kind' => 'helper', 'level' => 'view'])->assertForbidden();

        $example->forceFill(['owner_id' => $this->member()->id])->save();
        $this->logInAs($me)->delete(route('sample.destroy'));
        $this->assertModelExists($example);
    }

    /** So a visitor always has something to press. */
    public function test_the_latest_dose_of_the_example_is_open_and_the_earlier_ones_are_taken(): void
    {
        $this->clockIs('14:30');
        $plan = DayPlan::slots($this->register()->people()->first(), today());

        $this->assertSame(['morning' => 'done', 'noon' => 'due', 'night' => 'later'], $plan->pluck('state', 'slot')->all());
    }

    public function test_the_example_never_wakes_up_a_phone_and_never_reaches_a_real_doctor(): void
    {
        [$example, $real] = [($me = $this->register())->people()->first(), $this->profileMadeBy($me)];
        $this->medicine(person: $real);
        $this->clockIs('22:00');                             // both have a tablet now
        $this->assertSame([route('today', $real)], array_column($this->logInAs($me)->getJson(route('reminders.due'))->json(), 'url'));

        $this->get($ask = route('checkup.create', [$example, $this->doctor()]))->assertForbidden();
        $this->post($ask, ['question' => 'What happens when I tap here?', 'agree' => 1])->assertForbidden();
    }
}
