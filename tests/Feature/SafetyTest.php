<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

/** Things that hold for the whole site: headers, limits and strange requests. */
class SafetyTest extends TestCase
{
    private function login(string $email, string $password = 'secret123')
    {
        return $this->asGuest()->post(route('login'), ['email' => $email, 'password' => $password]);
    }

    /** A guest at this address of the internet */
    private function guestAt(string $address): static
    {
        return $this->asGuest()->withServerVariables(['REMOTE_ADDR' => $address]);
    }

    /** Also when something goes wrong: broken letters in the address, a request that is too large, an error of the site itself. */
    public function test_every_answer_has_the_safety_headers_and_never_stays_in_the_browser(): void
    {
        Exceptions::fake();                                  // keeps the error out of the log
        config(['app.debug' => false]);
        Route::middleware('web')->get('/broken', fn () => throw new RuntimeException);
        $this->person->forceFill(['card_code' => 'code'])->save();
        $pages = [route('today', $this->person) => 200, '/no-such-page' => 404, '/%FF' => 400, '/broken' => 500];
        $answers = array_map(fn ($page) => $this->get($page)->assertStatus($pages[$page]), array_keys($pages));
        $answers[] = $this->call('POST', '/login', server: ['CONTENT_LENGTH' => 99999999])->assertStatus(413);
        $answers[] = $this->asGuest()->get('/card/code')->assertOk();                    // on the phone of a stranger

        foreach ($answers as $answer) {
            $answer->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('Referrer-Policy', 'same-origin');
            $this->assertStringContainsString('no-store', $answer->headers->get('Cache-Control'));
            $policy = $answer->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self';", $policy);
            $this->assertStringContainsString("frame-ancestors 'none'", $policy);
            $this->assertStringNotContainsString('unsafe', $policy);
        }

        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    }

    public function test_every_error_has_its_own_page_in_both_languages(): void
    {
        foreach ([400, 403, 404, 405, 413, 419, 422, 429, 500, 503] as $code) {
            Route::middleware('web')->get("/error/$code", fn () => abort($code));

            $this->withUnencryptedCookie('language', 'en')->get("/error/$code")->assertStatus($code)->assertSee('Go to the first page');
            $this->withUnencryptedCookie('language', 'bn')->get("/error/$code")->assertStatus($code)->assertSee('প্রথম');
        }
    }

    /** These two are stopped before the page has a route: the address of a button typed by hand, and a photo that is too large. */
    public function test_an_early_error_speaks_the_language_of_the_visitor_too(): void
    {
        foreach (['en' => 'Go to the first page', 'bn' => 'প্রথম পাতায় যান'] as $language => $words) {
            app()->setLocale('bn');                          // every visit begins with the first language of the app
            $this->withUnencryptedCookie('language', $language)->get('/logout')->assertStatus(405)->assertSee($words);
            $this->call('POST', '/login', cookies: ['language' => $language], server: ['CONTENT_LENGTH' => 99999999])->assertStatus(413)->assertSee($words);
        }
    }

    /** The log in ends over night, or in another tab. After the next log in every word stands in the form again, once. */
    public function test_what_was_typed_waits_until_the_log_in_is_done(): void
    {
        $question = $this->checkup($this->doctor());
        $page = route('desk.show', $question);
        $this->asGuest()->from($page)->post($page, ['advice' => 'Less salt, please.'])->assertRedirect(route('login'));
        $this->get(route('login'))->assertSee('everything you typed is kept');

        $this->post(route('login'), ['email' => $question->doctor->user->email, 'password' => 'secret123'])->assertRedirect($page);
        $this->get(route('desk'))->assertDontSee('Less salt, please.');
        $this->get($page)->assertSee('Less salt, please.')->assertSee('What you typed is still here');
        $this->get($page)->assertDontSee('Less salt, please.');
        $this->assertNull($question->refresh()->advice);
    }

    /** An old phone proves a form only with the secret token, and after a night that one is too old. */
    public function test_a_form_that_was_open_for_too_long_comes_back_with_everything_in_it(): void
    {
        $this->app['env'] = 'local';                         // the check of the secret token is switched off while testing
        $form = route('reading.create', [$this->person, 'type' => 'symptom']);
        $this->from($form)->post(route('reading.store', $this->person), ['type' => 'symptom', 'note' => 'Dizzy since noon', 'password' => 'x'])->assertRedirect($form);
        $this->assertSame(['type', 'note'], array_keys(session('_old_input')));                       // never a password
        $this->get($form)->assertSee('Dizzy since noon')->assertSee('Press the button once more');
        $this->assertDatabaseCount('readings', 0);
    }

    /** On top of the limit for the whole site: 60 forms in a minute, 600 for all guests of one address. */
    public function test_these_forms_have_a_limit_of_their_own(): void
    {
        $forms = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => ! in_array('GET', $route->methods()) && preg_grep('/^throttle:/', $route->gatherMiddleware()))->map->uri();

        $this->assertEqualsCanonicalizing([
            'start', 'login', 'login/key', 'admin/key', 'register', 'register/code', 'forgot-password', 'reset-password', 'contact',
            'account/address', 'account/address/code', 'account/password', 'account',
            'demo/{role}', 'sample', 'invite/{token}', 'people/{person}/invites', 'desk/papers',
            'people/{person}/ask/{doctor}', 'people/{person}/checkups/{checkup}/complaint', 'people/{person}/prescription', 'blood/requests', 'blood/requests/{id}/answer',
        ], $forms->values()->all());
    }

    public function test_after_five_wrong_passwords_this_account_has_to_wait_a_minute(): void
    {
        $email = $this->person->owner->email;
        collect(range(1, 5))->each(fn () => $this->login($email, 'wrong1234')->assertSessionHasErrors('email'));
        $this->login($email)->assertSessionHasErrors('limit');
        $this->login($this->member()->email)->assertRedirect(route('app'));          // others are not stopped

        $this->clockIs('12:01:01');
        $this->login($email)->assertRedirect(route('app'));
    }

    /** Guessing one account from many computers. The form for a new password counts too and is faster than 60 log ins. */
    public function test_one_account_is_also_protected_against_many_addresses(): void
    {
        $email = $this->person->owner->email;
        collect(range(1, 60))->each(fn ($n) => $this->guestAt("10.0.0.$n")->post(route('password.update'), ['email' => $email]));

        $this->guestAt('10.0.0.99')->login($email)->assertSessionHasErrors('limit');
    }

    /** The email box takes any text. Someone types the number of an account there, or the address of a network. */
    public function test_the_counters_of_different_people_never_mix(): void
    {
        foreach ([$this->person->owner_id, '203.0.113.7'] as $email) {
            collect(range(1, 60))->each(fn ($n) => $this->guestAt("10.0.0.$n")->post(route('password.update'), ['email' => (string) $email]));
        }

        $form = ['current_password' => 'secret123', 'password' => 'new-secret1'];
        $this->guestAt('203.0.113.7')->logInAs($this->person->owner)->put(route('account.password'), $form)->assertSessionHasNoErrors();
        $this->assertSame(1, RateLimiter::attempts(md5('login'.'login:203.0.113.7')));   // only his own try
    }

    /** One home with IPv6 has millions of addresses, only the first half of them stays the same. */
    public function test_all_addresses_of_one_home_count_together(): void
    {
        $mail = fn (string $address) => $this->guestAt($address)->post(route('password.email'), ['email' => uniqid().'@example.com']);
        collect(range(1, 10))->each(fn ($n) => $mail("2001:db8:1:2::$n")->assertSessionHasNoErrors());

        $mail('2001:db8:1:2:ffff::1')->assertSessionHasErrors('limit');
        $mail('2001:db8:1:3::1')->assertSessionHasNoErrors();
    }

    public function test_one_account_cannot_write_without_end(): void
    {
        RateLimiter::increment(md5('web'."day:user {$this->person->owner_id}"), 86400, 1500);

        $this->post(route('contact.store', $this->person), ['name' => 'Rafi', 'phone' => '01712345678'])->assertSessionHasErrors('limit');
        $this->get(route('today', $this->person))->assertOk();
    }

    /** Three mails in an hour are allowed. After 100 refused tries only the pages open that somebody may need right now. */
    public function test_an_address_that_never_stops_sending_is_locked_out_for_half_an_hour(): void
    {
        $answers = array_map(fn () => $this->asGuest()->post(route('password.email'), ['email' => 'arif@example.com'])->getSession()->all(), range(1, 104));
        $this->assertSame([true, false], [isset($answers[2]['done']), isset($answers[3]['done'])]);

        $this->person->forceFill(['card_code' => 'code'])->save();
        collect(['/first-aid', '/first-aid/stroke', '/card/code', '/offline'])->each(fn ($help) => $this->get($help)->assertOk());
        $this->get(route('home'))->assertTooManyRequests();
        $this->clockIs('12:31');
        $this->get(route('home'))->assertOk();
    }

    public function test_an_account_that_never_stops_is_locked_out_alone(): void
    {
        collect(range(1, 162))->each(fn () => $this->post(route('reading.store', $this->person)));   // 60 in a minute are allowed, 102 are refused

        $this->get(route('today', $this->person))->assertTooManyRequests();
        $this->logInAs($this->member())->get(route('person.create'))->assertOk();
        $this->asGuest()->get(route('home'))->assertOk();
    }

    /** A whole class can sit behind one address. Too many requests in a minute stop everything for a minute, but never for half an hour. */
    public function test_a_busy_network_waits_a_minute_and_is_never_locked_out(): void
    {
        RateLimiter::increment(md5('address'.'all:127.0.0.1'), 60, 3000);
        collect(['/account', '/no-such-page', '/up'])->each(fn ($page) => $this->get($page)->assertTooManyRequests());
        collect(['/people', '/nothing'])->each(fn ($form) => $this->post($form)->assertTooManyRequests());
        $this->asGuest();
        collect(range(1, 110))->each(fn () => $this->get(route('home'))->assertTooManyRequests());

        $this->clockIs('12:02');
        $this->get(route('home'))->assertOk();
    }

    /** Someone sends a false address along, so that the mail for a new password leads to a false site. "log" means: there is no mailbox. */
    public function test_the_live_site_links_only_to_itself_and_says_when_it_cannot_send_mail(): void
    {
        config(['mail.default' => 'smtp']);
        $this->asGuest()->get('/forgot-password')->assertSee('name="email"', false);
        config(['app.url' => 'https://health.example.org', 'mail.default' => 'log']);
        $this->app['env'] = 'production';
        (new AppServiceProvider($this->app))->boot();

        $this->get('/forgot-password')->assertOk()->assertDontSee('name="email"', false)->assertSee('This site does not send emails yet');
        $this->get('http://false.example.com/login')->assertSee('https://health.example.org/register')->assertDontSee('http://false.example.com');
    }

    public function test_strange_input_never_breaks_a_page(): void
    {
        $list = route('records', [$this->person, 'type' => 'symptom']);
        $this->post($list, ['type' => 'symptom', 'note' => "Tired \xFF"])->assertRedirect();          // half of a letter
        $this->getJson($list)->assertOk()->assertJsonPath('readings.0.note', 'Tired ?');

        $this->postJson($list, ['type' => 'bp', 'systolic' => 130, 'diastolic' => '1e999999999'])->assertUnprocessable();
        $this->postJson($list, ['type' => 'bp', 'systolic' => 130, 'diastolic' => 80, 'taken_at' => 1e30])->assertUnprocessable();
        $this->post(route('dose.store', $this->person), ['slot' => 'morning', 'date' => "2026-12-26\0x"])->assertSessionHasErrors('date');
        $this->getJson(route('check', ['systolic' => ['a'], 'diastolic' => 80]))->assertUnprocessable();
        $this->asGuest()->post(route('login'), ['email' => ['a'], 'password' => ['b']])->assertSessionHasErrors('email');
        $this->get(route('login'))->assertOk();
    }

    public function test_passwords_are_never_kept_for_the_next_page(): void
    {
        $wrong = ['confirm_password' => 'wrong', 'current_password' => 'wrong', 'password' => 'wrong', 'other' => 'text'];

        foreach (['account.password' => 'put', 'account.destroy' => 'delete'] as $form => $method) {
            $kept = $this->call($method, route($form), $wrong)->assertSessionHasErrors()->getSession()->getOldInput();
            $this->assertSame(['other' => 'text'], $kept, $form);
        }
    }

    public function test_the_small_box_on_the_first_page_explains_a_pressure(): void
    {
        $this->getJson(route('check', ['systolic' => '১৩২', 'diastolic' => '৮৪']))->assertOk()
            ->assertJson(['group' => 'high1'])->assertJsonStructure(['group', 'label', 'steps' => [0]]);
    }
}
