<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** Register, log in, a new password and "delete my account". */
class AccountTest extends TestCase
{
    private User $arif;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arif = $this->person->owner;
        $this->asGuest();
    }

    private function register(array $more = [])
    {
        return $this->post(route('register'), ['name' => 'Rafi', 'email' => 'Rafi@Example.com', 'password' => 'secret123', 'role' => 'member', ...$more]);
    }

    private function login(string $email, string $password = 'secret123')
    {
        return $this->post(route('login'), ['email' => $email, 'password' => $password]);
    }

    private function deleteAccount(string $password = 'secret123')
    {
        return $this->logInAs($this->arif)->delete(route('account.destroy'), ['confirm_password' => $password]);
    }

    public function test_a_family_member_can_register_and_log_in_again(): void
    {
        $this->register(['password' => "secret123\0"])->assertRedirect(route('app'));             // a sign that nobody can see does not count
        $this->assertDatabaseMissing('users', ['password' => 'secret123']);          // only a hash is stored
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->login('rafi@example.com')->assertRedirect(route('app'));              // capital letters do not matter
    }

    public function test_a_doctor_can_register_but_nobody_can_become_an_admin(): void
    {
        $this->register(['role' => 'admin'])->assertSessionHasErrors('role');
        $this->register(['role' => 'doctor', 'demo_room' => 'room'])->assertRedirect(route('desk'));
        $this->patch(route('account.update'), ['name' => 'New name', 'role' => 'admin', 'demo_room' => 'room']);

        $this->assertDatabaseHas('users', ['name' => 'New name', 'role' => 'doctor', 'demo_room' => null]);
        $this->assertDatabaseCount('doctors', 0);            // the papers are still missing
    }

    public function test_a_weak_password_and_an_email_that_has_an_account_are_refused(): void
    {
        collect(['abc123', 'onlyletters', '12345678'])->each(fn ($weak) => $this->register(['password' => $weak])->assertSessionHasErrors('password'));
        collect(['rafi', strtoupper($this->arif->email)])->each(fn ($email) => $this->register(['email' => $email])->assertSessionHasErrors('email'));
    }

    /** A doctor or the admin may sit at a computer that others use too. */
    public function test_only_a_family_stays_logged_in_for_a_long_time(): void
    {
        foreach (['doctor' => 0, 'admin' => 0, 'member' => 1] as $role => $count) {      // the member last: a test collects the cookies of all requests
            $cookies = $this->asGuest()->login($this->user($role)->email)->assertRedirect()->headers->getCookies();
            $this->assertCount($count, preg_grep('/^remember_/', array_map(fn ($cookie) => $cookie->getName(), $cookies)), $role);
        }
    }

    /** Otherwise a stranger could find out who has an account. The time must not tell it either, so a failed log in always takes as long. */
    public function test_a_wrong_password_and_an_unknown_email_get_the_same_answer(): void
    {
        Mail::fake();
        $this->assertGreaterThanOrEqual(500_000, (require config_path('auth.php'))['timebox_duration']);
        $answers = array_map(fn ($email) => [
            $this->login($email, 'wrong1234')->assertSessionHasErrors('email')->getSession()->get('errors')->first('email'),
            $this->post(route('password.email'), ['email' => $email])->assertSessionHas('done')->getSession()->get('done'),
        ], [$this->arif->email, 'nobody@example.com']);

        $this->assertSame($answers[0], $answers[1]);
        Mail::assertSentCount(1);
        Sleep::assertSlept(fn ($time) => $time->totalSeconds > 2.5, 2);          // sending a mail takes a second or two, so "nobody" waits as long
    }

    public function test_a_forgotten_password_can_be_set_again_once_and_within_an_hour(): void
    {
        Mail::fake();
        [$first, $late] = array_map(function (User $user) {
            $this->post(route('password.email'), ['email' => $user->email]);
            $link = Mail::sent(Letter::class, fn ($mail) => $mail->hasTo($user->email))->first()->button[1];

            return ['token' => basename(parse_url($link, PHP_URL_PATH)), 'email' => $user->email, 'password' => 'new-secret1'];
        }, [$this->arif, $this->member()]);

        $this->post(route('password.update'), $first)->assertRedirect(route('login'));
        $this->post(route('password.update'), [...$first, 'password' => 'third-secret1'])->assertSessionHasErrors('email');
        $this->clockIs('13:01');
        $this->post(route('password.update'), $late)->assertSessionHasErrors('email');
        $this->login($first['email'], 'new-secret1')->assertRedirect(route('app'));
        $this->assertNotNull(auth()->user()->email_verified_at);          // the link came by mail, so the address is proven
    }

    /** The name and the easy screen have a form each, so one must not change the other. */
    public function test_the_settings_save_the_name_and_the_easy_screen(): void
    {
        $page = $this->logInAs($this->arif)->get(route('account'))->assertOk()->assertSeeInOrder(['Settings', 'Text size', 'Sound', 'Colours', 'Language', 'Easy screen', 'Reminders on this phone', 'My account']);
        $page->assertSee('name="easy" value="0"><button aria-pressed="true"', false);

        $this->patch(route('account.update'), ['easy' => 1])->assertSessionHas('done');
        $this->patch(route('account.update'), ['name' => 'Arif R.'])->assertSessionHas('done');
        $this->patch(route('account.update'), ['name' => ''])->assertSessionHasErrors('name');
        $this->patch(route('account.update'), ['easy' => 'maybe'])->assertSessionHasErrors('easy');
        $this->assertSame(['Arif R.', true], [$this->arif->refresh()->name, $this->arif->easy]);
        $this->logInAs($this->arif)->get(route('account'))->assertSee('name="easy" value="1"><button aria-pressed="true"', false);
    }

    public function test_doctors_and_admins_have_the_same_settings_without_the_parts_of_a_family(): void
    {
        foreach (['doctor', 'admin'] as $role) {
            $this->logInAs($this->user($role))->get(route('account'))->assertOk()->assertSee('Text size')->assertDontSee('Easy screen')->assertDontSee('Reminders on this phone');
        }
    }

    public function test_the_size_of_the_letters_comes_from_the_cookie(): void
    {
        foreach (['' => '', 'large' => 'large', 'huge' => 'huge', 'nonsense' => ''] as $cookie => $size) {
            $page = $this->withUnencryptedCookie('size', $cookie)->logInAs($this->arif)->get(route('account'));
            $page->assertSee('data-size="'.$size.'"', false)->assertSee('data-set="size" value="'.$size.'" aria-pressed="true"', false);
        }
    }

    /** Someone who fears that a stranger is logged in changes the password. Then the stranger must be out. */
    public function test_a_new_password_needs_the_old_one_and_logs_out_all_other_devices(): void
    {
        $this->login($this->arif->email);
        $this->put(route('account.password'), ['current_password' => 'wrong1234', 'password' => 'new-secret1'])->assertSessionHasErrors('current_password');
        $this->put(route('account.password'), ['current_password' => 'secret123', 'password' => 'new-secret1'])->assertSessionHasNoErrors();
        $this->get(route('account'))->assertOk();

        $this->arif->update(['password' => 'other-secret1']);                       // now it is changed on another phone
        $this->app['auth']->forgetGuards();
        $this->get(route('account'))->assertRedirect(route('login'));
    }

    public function test_the_account_is_deleted_with_its_profiles_and_records(): void
    {
        $this->arif->update(['password' => 'my secret 12 ']);                       // a space at the end can be a part of a password
        $this->pressure();
        $this->pressure(person: $this->profileMadeBy($this->arif));
        $this->pressure(person: $this->profileMadeBy($rafi = $this->member(), ['owner_id' => $this->arif->id]));       // Rafi made it, but it is hers
        $this->arif->devices()->create(['address' => 'https://fcm.googleapis.com/phone', 'address_hash' => 'x']);

        $this->deleteAccount('my secret 12')->assertSessionHasErrors('confirm_password');
        $this->deleteAccount('my secret 12 ')->assertRedirect(route('home'));
        $this->assertGuest();
        collect(['people', 'readings', 'devices'])->each(fn ($table) => $this->assertDatabaseCount($table, 0));
        $this->assertSame([$rafi->id], User::pluck('id')->all());
    }

    /** Arif made the profile and asked the doctor, but everything in it belongs to his father. */
    public function test_a_profile_that_belongs_to_someone_else_stays_complete(): void
    {
        $abba = $this->member('Abba');
        $father = $this->profileMadeBy($this->arif, ['owner_id' => $abba->id]);
        $this->pressure(more: ['added_by' => $this->arif->id], person: $father);
        $this->checkup($this->doctor(), person: $father);
        $this->deleteAccount();

        $this->assertSame([$abba->id, 1, 1], [$father->refresh()->created_by, $father->checkups()->count(), $father->readings()->count()]);
        $this->logInAs($abba)->get(route('records', $father))->assertOk()->assertSee('someone');
    }

    public function test_a_form_without_its_secret_token_is_refused(): void
    {
        $this->app['env'] = 'local';                         // the check is switched off while testing
        $this->register()->assertSessionHasErrors('limit');
        $this->assertDatabaseCount('users', 1);
    }
}
