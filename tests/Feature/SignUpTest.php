<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\User;
use App\Support\Post;
use App\Support\SignUp;
use App\Support\SystemCheck;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Mockery;
use Tests\TestCase;

/** With a mail server a new account opens only with the code from the mail. */
class SignUpTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->asGuest();
    }

    private function register(array $more = [])
    {
        return $this->post(route('register'), ['name' => 'Rafi', 'email' => 'Rafi@Example.com', 'password' => 'secret123', 'role' => 'member', ...$more]);
    }

    private function type(string $code)
    {
        return $this->post(route('register.code'), ['code' => $code]);
    }

    private function newestCode(string $email = 'rafi@example.com'): ?string
    {
        return Mail::sent(Letter::class, fn ($mail) => $mail->hasTo($email))->last()?->code;
    }

    public function test_the_account_opens_when_the_code_from_the_mail_is_typed(): void
    {
        $this->register()->assertRedirect(route('register.code'));
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'rafi@example.com']);                  // nothing is stored before the code is right
        $this->get(route('register.code'))->assertOk()->assertSee('rafi@example.com')->assertDontSee($this->newestCode());

        $this->type(strtr($this->newestCode(), ['1' => '১', '2' => '২', '3' => '৩']).' ')->assertRedirect(route('app'));       // Bangla digits are fine
        $user = auth()->user();
        $this->assertSame(['rafi@example.com', 'member'], [$user->email, $user->role]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('secret123', $user->password));
        $this->assertSame(3, $user->people()->where('is_sample', true)->count());                // the example family
        $this->assertNull(session('sign-up'));
    }

    public function test_the_code_stands_in_the_subject_and_the_mail_is_in_the_language_of_the_visitor(): void
    {
        $this->app->setLocale('bn');
        $mail = Letter::code('482913');
        $this->assertStringStartsWith('482913 ', $mail->envelope()->subject);
        $mail->assertSeeInHtml('482913')->assertSeeInHtml('১৫ মিনিট')->assertSeeInText('482913');
        foreach ([Letter::alreadyHere(), Letter::newPassword('https://example.com/x?a=1&b=2'), Letter::welcome('<b>Rafi</b>')] as $mail) {
            $mail->assertDontSeeInHtml('<b>Rafi</b>', false)->assertSeeInText($mail->button[1]);
        }
    }

    public function test_after_five_wrong_codes_only_a_new_one_helps(): void
    {
        $this->register();
        $code = $this->newestCode();
        $wrong = $code === '111111' ? '222222' : '111111';
        collect(range(1, 5))->each(fn () => $this->type($wrong)->assertSessionHasErrors('code'));
        $this->type($code)->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post(route('register.again'))->assertSessionHas('done');
        $this->type($this->newestCode())->assertRedirect(route('app'));
    }

    /** A program sends all its guesses at the same moment. Then every request has loaded the session before the first one has counted. */
    public function test_guesses_at_the_same_moment_are_counted_too(): void
    {
        $this->register();
        $loaded = session('sign-up');

        foreach (['000000', '000001', '000002', '000003', '000004', $this->newestCode()] as $guess) {
            session(['sign-up' => $loaded]);
            $this->assertNull(SignUp::user($guess));
        }
    }

    public function test_a_code_works_for_fifteen_minutes_and_only_for_the_visitor_who_asked(): void
    {
        $this->register();
        $code = $this->newestCode();
        $this->asGuest()->type($code)->assertRedirect(route('register'));                        // another phone
        $this->get(route('register.code'))->assertRedirect(route('register'));
        $this->post(route('register.again'))->assertRedirect(route('register'));

        $this->register(['email' => 'late@example.com']);
        $this->clockIs('12:15:01');
        $this->type($this->newestCode('late@example.com'))->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    /** Otherwise a stranger could find out who has an account. */
    public function test_an_address_with_an_account_gets_another_mail_and_the_page_looks_the_same(): void
    {
        $email = $this->person->owner->email;
        $this->register(['email' => $email])->assertRedirect(route('register.code'))->assertSessionHasNoErrors();
        $mail = Mail::sent(Letter::class)->first();
        $this->assertNull($mail->code);
        $this->assertSame(route('login'), $mail->button[1]);
        $this->type('none')->assertSessionHasErrors('code');
        $this->assertSame(1, User::where('email', $email)->count());
    }

    /** The rules for an address allow quotes, comments and brackets. Nobody has such an address, but somebody may try with it to talk to the mail server. */
    public function test_a_mail_goes_only_to_a_plain_address(): void
    {
        foreach (['"a b"@example.com', "\"a\r\n RCPT TO:<c@example.com>\"@example.com", 'a(note)@example.com', 'a@[127.0.0.1]', "a@example.com\r\nBcc: c@example.com"] as $trick) {
            $this->assertFalse(Post::send($trick, Letter::code('123456')), $trick);
            $this->register(['email' => $trick])->assertSessionHasErrors();
        }
        Mail::assertNothingSent();
        $this->assertTrue(Post::send("o'neil.rafi+medi@mail.example.com", Letter::code('123456')));
    }

    public function test_nobody_can_fill_a_mailbox_or_become_an_admin(): void
    {
        $this->register(['role' => 'admin'])->assertSessionHasErrors('role');
        $this->register(['password' => 'short'])->assertSessionHasErrors('password');
        Mail::assertNothingSent();

        collect(range(1, 5))->each(fn () => $this->register()->assertSessionHasNoErrors());
        $this->register()->assertSessionHasErrors('limit');
        $this->register(['email' => 'other@example.com'])->assertSessionHasNoErrors();
        Mail::assertSentCount(6);
        $this->clockIs('13:00:01');
        $this->register()->assertSessionHasNoErrors();
    }

    public function test_the_last_code_stays_good_when_no_new_mail_can_leave(): void
    {
        $this->register();
        collect(range(1, 4))->each(fn () => $this->post(route('register.again'))->assertSessionHasNoErrors());
        $this->post(route('register.again'))->assertSessionHasErrors('limit');
        $this->type($this->newestCode())->assertRedirect(route('app'));
    }

    /** The mail service sends 100 mails a day for free. */
    public function test_after_95_mails_on_one_day_none_leaves(): void
    {
        foreach (range(1, 95) as $n) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.'.intdiv($n, 30).'.1'])->register(['email' => "a$n@example.com"]);
        }
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->register(['email' => 'b@example.com'])->assertSessionHasErrors('limit');
        Mail::assertSentCount(95);
    }

    /** Otherwise one visitor could use up the mails, and nobody else could sign up on that day. */
    public function test_one_address_never_gets_more_than_half_of_them(): void
    {
        foreach (['12:00', '13:01'] as $hour => $clock) {
            $this->clockIs($clock);
            collect(range(1, 40))->each(fn ($n) => $this->register(['email' => "a$hour.$n@example.com"]));
        }
        Mail::assertSentCount(47);
        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])->register(['email' => 'b@example.com'])->assertSessionHasNoErrors();
    }

    public function test_the_page_says_so_when_the_mail_server_does_not_answer(): void
    {
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('no answer'));
        $this->register()->assertSessionHasErrors('limit');
        $this->assertGuest();

        // The admin sees it, until the next mail leaves.
        $mail = fn () => collect(SystemCheck::for($this->user('admin')))->firstWhere('name', 'Email')->ok;
        $this->assertFalse($mail());
        Mail::shouldReceive('to')->once()->andReturn(Mockery::mock(['send' => null]));
        $this->register()->assertSessionHasNoErrors();
        $this->assertTrue($mail());
    }
}
