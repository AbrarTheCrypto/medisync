<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\Person;
use App\Models\Reading;
use App\Models\User;
use App\Support\Guest;
use App\Support\Tally;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Everybody can use the app at once. An account comes later, and everything that was written until then comes along. */
class GuestTest extends TestCase
{
    private const FORM = ['name' => 'Rafi', 'email' => 'rafi@example.com', 'password' => 'secret123', 'role' => 'member'];

    /** A guest with a profile of his own and one pressure in it, and one in the example. */
    private function guestWithData(): array
    {
        $guest = $this->asTemporary();
        $this->post(route('person.store'), ['name' => 'Rafi', 'relation' => 'Me']);
        $own = Person::where('created_by', $guest->id)->where('is_sample', false)->sole();
        $example = Person::where('created_by', $guest->id)->where('is_sample', true)->first();

        foreach ([$own, $example] as $person) {
            $this->post(route('reading.store', $person), ['type' => 'bp', 'systolic' => 131, 'diastolic' => 84, 'pulse' => 71]);
        }

        return [$guest, $own, $example];
    }

    public function test_one_tap_opens_the_app_with_the_example_family(): void
    {
        $this->asGuest()->get(route('home'))->assertOk()->assertSee(route('start'));
        $guest = $this->asTemporary();

        $this->assertTrue($guest->isGuest());
        $this->assertSame(3, $guest->people()->count());
        $this->followingRedirects()->get(route('app'))->assertOk()->assertSee('You are here without an account')->assertSee('data-join', false);
        $this->post(route('start'))->assertRedirect(route('app'));                              // a second tap changes nothing
        $this->assertSame(1, User::where('email', 'like', '%'.User::GUEST)->count());
    }

    public function test_nobody_can_log_in_to_a_guest_and_the_admin_does_not_see_him(): void
    {
        $guest = $this->asTemporary();
        $this->assertNull($guest->password);
        $this->asGuest()->post(route('login'), ['email' => $guest->email, 'password' => 'null'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertFalse(User::visibleTo($this->user('admin'))->whereKey($guest->id)->exists());
    }

    public function test_an_account_keeps_everything_the_guest_has_written(): void
    {
        [$guest, $own, $example] = $this->guestWithData();
        $this->get(route('register'))->assertOk()->assertSee('Everything you have written until now stays');

        $this->post(route('register'), self::FORM)->assertRedirect(route('app'));
        $user = auth()->user();

        $this->assertTrue($user->is($guest));                                                   // the same row, now with a name and an address
        $this->assertSame(['rafi@example.com', false], [$user->email, $user->isGuest()]);
        $this->assertSame(2, Reading::where('added_by', $user->id)->where('systolic', 131)->where('pulse', 71)->count());
        $this->assertSame($user->id, $own->fresh()->owner_id);
        $this->assertSame(4, $user->people()->count());                                         // the example is not made new
        $this->get(route('today', $example))->assertOk()->assertDontSee('data-join', false);
        $this->assertSame([1, 1, 0], [Tally::of('guests', 1), Tally::of('joined', 1), Tally::of('new', 1)]);
    }

    public function test_it_also_stays_when_the_address_is_proven_by_a_code(): void
    {
        [$guest, $own] = $this->guestWithData();
        config(['mail.default' => 'smtp']);
        Mail::fake();

        $this->post(route('register'), self::FORM)->assertRedirect(route('register.code'));
        $this->assertTrue($guest->fresh()->isGuest());                                          // nothing changes before the code is right
        $this->post(route('register.code'), ['code' => Mail::sent(Letter::class)->last()->code])->assertRedirect(route('app'));
        $this->assertTrue(auth()->user()->is($guest));
        $this->assertNotNull(auth()->user()->email_verified_at);
        $this->assertSame($guest->id, $own->fresh()->owner_id);
    }

    public function test_the_own_profiles_move_to_an_account_that_exists_already(): void
    {
        $account = $this->member('Rafi');
        [$guest, $own, $example] = $this->guestWithData();

        $this->post(route('login'), ['email' => $account->email, 'password' => 'secret123'])->assertRedirect(route('app'))->assertSessionHas('done');
        $this->assertAuthenticatedAs($account);
        $this->assertSame([$account->id, $account->id], [$own->fresh()->owner_id, $own->fresh()->created_by]);
        $this->assertSame(1, Reading::where('added_by', $account->id)->count());
        $this->assertModelMissing($guest);
        $this->assertModelMissing($example);
        $this->get(route('today', $own))->assertOk()->assertSee('131');
    }

    public function test_a_wrong_password_changes_nothing(): void
    {
        $account = $this->member();
        [$guest, $own] = $this->guestWithData();

        $this->post(route('login'), ['email' => $account->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertTrue(auth()->user()->is($guest));
        $this->assertModelExists($own);
    }

    public function test_a_doctor_brings_no_profiles_along(): void
    {
        $doctor = $this->doctor()->user;
        [$guest, $own] = $this->guestWithData();

        $this->post(route('login'), ['email' => $doctor->email, 'password' => 'secret123'])->assertRedirect(route('desk'));
        $this->assertModelMissing($guest);
        $this->assertModelMissing($own);
    }

    public static function reachingOthers(): array
    {
        return [
            'an invitation' => ['invite.create', ['kind' => 'helper', 'level' => 'view']],
            'the emergency card' => ['card.toggle', ['on' => 1]],
            'asking for blood' => ['blood.ask', []],
            'a promise to give blood' => ['blood.answer', []],
        ];
    }

    #[DataProvider('reachingOthers')]
    public function test_what_reaches_other_people_needs_an_account(string $route, array $data): void
    {
        [, $own] = $this->guestWithData();
        $url = match ($route) {
            'blood.ask' => route($route),
            'blood.answer' => route($route, 1),
            default => route($route, $own),
        };

        $this->post($url, $data)->assertRedirect(route('register'))->assertSessionHas('why');
        $this->postJson($url, $data)->assertForbidden();
        $this->assertDatabaseCount('invites', 0);
        $this->assertDatabaseCount('blood_requests', 0);
        $this->assertNull($own->fresh()->card_code);
    }

    public function test_reminders_need_an_account_too(): void
    {
        $this->asTemporary();
        $this->postJson(route('reminders.store'), ['address' => 'https://fcm.googleapis.com/fcm/send/abc'])->assertForbidden();
        $this->assertDatabaseCount('devices', 0);
    }

    public function test_an_invitation_waits_until_the_account_is_open(): void
    {
        $link = route('invite', $this->tokenFor($this->person));
        $this->asTemporary();

        $this->get($link)->assertRedirect(route('register'));
        $this->post(route('register'), self::FORM)->assertRedirect($link);
        $this->get($link)->assertOk()->assertSee($this->person->name);
    }

    private function tokenFor(Person $person): string
    {
        $this->post(route('invite.create', $person), ['kind' => 'helper', 'level' => 'view']);

        return basename(session('link'));
    }

    public function test_leaving_deletes_everything(): void
    {
        [$guest, $own] = $this->guestWithData();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->assertModelMissing($guest);
        $this->assertModelMissing($own);
    }

    public function test_the_offer_never_comes_in_an_emergency_or_during_a_measurement(): void
    {
        [, $own] = $this->guestWithData();
        $this->get(route('emergency', $own))->assertOk()->assertDontSee('data-join', false);
        $this->get(route('reading.create', $own))->assertOk()->assertDontSee('data-join', false);
        $this->get(route('medicines', $own))->assertOk()->assertSee('data-join', false);
    }

    /** Playing with the example is no reason to ask. After two things of his own the app asks sooner (offerAccount in js/app.js). */
    public function test_the_page_knows_how_much_he_has_written(): void
    {
        $this->asTemporary();
        $this->followingRedirects()->get(route('app'))->assertOk()->assertSee('data-written="0"', false);
        [, $own] = $this->guestWithData();
        $written = $own->readings()->count() + $own->medicines()->count();
        $this->assertGreaterThan(0, $written);
        $this->get(route('today', $own))->assertOk()->assertSee('data-written="'.$written.'"', false);
    }

    public function test_what_nobody_has_used_since_yesterday_is_deleted(): void
    {
        $guest = $this->asTemporary();
        $this->clockIs('2026-12-27 23:00');
        $this->assertSame(0, Guest::clean());
        $this->clockIs('2026-12-28 00:30');
        $this->assertSame(1, Guest::clean());
        $this->assertModelMissing($guest);
        $this->assertModelExists($this->person);                                                // accounts stay
    }

    public function test_there_are_never_too_many_guests(): void
    {
        $guest = $this->asTemporary();
        $row = fn ($i) => ['name' => 'Guest', 'email' => "g$i".User::GUEST, 'role' => 'member', 'seen_on' => today()->toDateString()];
        DB::table('users')->insert(array_map($row, range(1, Guest::MOST)));

        $this->assertSame(1, Guest::clean());
        $this->assertModelMissing($guest);                                                      // the oldest one
        $this->assertSame(Guest::MOST, User::where('email', 'like', '%'.User::GUEST)->count());
    }
}
