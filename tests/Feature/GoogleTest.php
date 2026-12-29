<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** "Continue with Google". Google itself is played by Http::fake: it always gives the card that stands in $this->card. */
class GoogleTest extends TestCase
{
    private array $card = [];

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google' => ['id' => 'our-id', 'secret' => 'our-secret'], 'mail.default' => 'smtp']);
        Mail::fake();
        $part = fn ($data) => rtrim(strtr(base64_encode(json_encode($data)), '+/', '-_'), '=');
        Http::fake(['oauth2.googleapis.com/*' => fn () => Http::response(['id_token' => $part(['alg' => 'RS256']).'.'.$part($this->card).'.sign'])]);
        $this->asGuest();
    }

    /** Goes to Google and comes back with this card. */
    private function comeBack(array $card = [], array $query = [], array $go = [])
    {
        $this->get(route('google', $go))->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth?client_id=our-id');
        $google = session('google');
        $this->card = [...['iss' => 'https://accounts.google.com', 'exp' => now()->addHour()->timestamp, 'aud' => 'our-id', 'sub' => '1234567890', 'nonce' => $google['nonce'], 'email' => 'Rafi@gmail.com', 'email_verified' => true, 'name' => 'Rafi Ahmed'], ...$card];

        return $this->get(route('google.back', ['state' => $google['state'], 'code' => 'abc', ...$query]));
    }

    private function refused($answer): void
    {
        $answer->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_a_new_visitor_gets_an_account_with_the_example_family_and_a_mail(): void
    {
        $this->comeBack()->assertRedirect(route('app'));
        $user = auth()->user();
        $this->assertSame(['Rafi Ahmed', 'rafi@gmail.com', 'member', '1234567890', null], [$user->name, $user->email, $user->role, $user->google_id, $user->password]);
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame(3, $user->people()->count());
        Mail::assertSent(Letter::class, fn ($mail) => $mail->hasTo('Rafi@gmail.com') && $mail->code === null);
        Http::assertSent(fn ($sent) => $sent['client_secret'] === 'our-secret' && $sent['code'] === 'abc' && strlen($sent['code_verifier']) === 64);

        $this->post(route('logout'));
        $this->comeBack(['email' => 'new-address@gmail.com'])->assertRedirect(route('app'));       // the number counts, the address may change
        $this->assertTrue(auth()->user()->is($user));
        Mail::assertSentCount(1);
    }

    public function test_a_doctor_can_open_an_account_but_nobody_becomes_an_admin(): void
    {
        $this->comeBack(go: ['as' => 'doctor'])->assertRedirect(route('desk'));
        $this->asGuest()->comeBack(['sub' => '2', 'email' => 'x@gmail.com'], go: ['as' => 'admin'])->assertRedirect(route('app'));
        $this->assertSame('member', auth()->user()->role);
    }

    public function test_an_account_with_the_same_proven_address_is_connected_and_keeps_its_password(): void
    {
        $user = $this->member();
        $user->forceFill(['email' => 'rafi@gmail.com', 'email_verified_at' => now()])->save();
        $this->comeBack()->assertRedirect(route('app'));
        $this->assertTrue(auth()->user()->is($user));
        $this->assertSame([$user->password, '1234567890'], [$user->fresh()->password, $user->fresh()->google_id]);
    }

    /** Somebody opened an account with the address of another person before mails were sent. When the real owner comes, he is out, also where he is still logged in. */
    public function test_somebody_who_never_proved_the_address_is_out_when_the_owner_comes(): void
    {
        $user = $this->member();
        $user->forceFill(['email' => 'rafi@gmail.com'])->save();
        $this->post(route('login'), ['email' => 'rafi@gmail.com', 'password' => 'secret123'])->assertRedirect(route('app'));
        $this->get(route('account'))->assertOk();
        $stranger = session()->all();

        $this->asGuest()->comeBack()->assertRedirect(route('app'));
        $this->assertTrue(auth()->user()->is($user));

        $this->asGuest()->withSession($stranger)->get(route('account'))->assertRedirect(route('login'));
        $this->asGuest()->post(route('login'), ['email' => 'rafi@gmail.com', 'password' => 'secret123'])->assertSessionHasErrors('email');
    }

    /** Only for gmail.com and for its own business customers Google knows who has the address today. */
    public function test_another_address_with_an_account_needs_the_password(): void
    {
        $user = $this->member();
        $user->forceFill(['email' => 'rafi@example.com', 'email_verified_at' => now()])->save();
        $this->refused($this->comeBack(['email' => 'rafi@example.com']));
        $this->comeBack(['email' => 'rafi@example.com', 'hd' => 'example.com'])->assertRedirect(route('app'));
        $this->refused($this->asGuest()->comeBack(['email' => 'rafi@example.com', 'hd' => 'example.com', 'sub' => 'somebody-else']));
    }

    public function test_a_false_answer_opens_nothing(): void
    {
        $this->refused($this->comeBack(query: ['state' => 'wrong']));
        $this->refused($this->comeBack(query: ['code' => '']));
        $this->refused($this->comeBack(['aud' => 'another-site']));
        $this->refused($this->comeBack(['iss' => 'https://example.com']));
        $this->refused($this->comeBack(['exp' => now()->subMinute()->timestamp]));
        $this->refused($this->comeBack(['nonce' => 'from-another-visit']));
        $this->refused($this->comeBack(['email_verified' => false]));
        $this->refused($this->get(route('google.back', ['state' => '', 'code' => 'abc'])));      // never went to Google
        $this->assertDatabaseMissing('users', ['email' => 'rafi@gmail.com']);
    }

    public function test_a_blocked_account_stays_outside(): void
    {
        $this->comeBack();
        auth()->user()->forceFill(['blocked_at' => now()])->save();
        $this->asGuest()->comeBack()->assertRedirect(route('login'))->assertSessionHas('blocked');
        $this->assertGuest();
    }

    public function test_an_account_without_a_password_is_deleted_with_its_email_address(): void
    {
        $this->comeBack();
        $this->get(route('account'))->assertOk()->assertSee('Connected with Google')->assertDontSee('current_password');
        $this->delete(route('account.destroy'), ['confirm_email' => 'wrong@gmail.com'])->assertSessionHasErrors('confirm_email');
        $this->delete(route('account.destroy'), ['confirm_email' => 'rafi@gmail.com'])->assertRedirect(route('home'));
        $this->assertDatabaseMissing('users', ['email' => 'rafi@gmail.com']);
    }

    public function test_without_the_keys_there_is_no_button_and_no_page(): void
    {
        $this->get(route('login'))->assertSee('Continue with Google');
        config(['services.google.id' => null]);
        $this->get(route('login'))->assertDontSee('Continue with Google');
        $this->get(route('google'))->assertNotFound();
        $this->refused($this->get(route('google.back', ['state' => 'a', 'code' => 'b'])));
        $this->assertSame(0, User::whereNotNull('google_id')->count());
    }
}
