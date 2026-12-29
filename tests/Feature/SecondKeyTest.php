<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\SecondKey;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** The admin of the live site needs his phone to log in. */
class SecondKeyTest extends TestCase
{
    private User $admin;

    private string $secret;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.second_key' => true]);
        $this->admin = $this->user('admin');
        $this->secret = SecondKey::fresh();
    }

    private function codeNow(): string
    {
        return SecondKey::code($this->secret, intdiv(now()->timestamp, 30));
    }

    private function password()
    {
        return $this->asGuest()->post(route('login'), ['email' => $this->admin->email, 'password' => 'secret123']);
    }

    /** The examples of the standard, so every app for codes shows the same as we do. */
    public function test_the_codes_are_those_of_the_standard(): void
    {
        $secret = 'GEZDGNBVGY3TQOJQGEZDGNBVGY3TQOJQ';
        $this->assertSame(['287082', '081804', '005924'], array_map(fn ($seconds) => SecondKey::code($secret, intdiv($seconds, 30)), [59, 1111111109, 1234567890]));
    }

    public function test_the_first_log_in_connects_the_phone(): void
    {
        $this->password()->assertRedirect(route('admin'));
        $this->get(route('admin'))->assertRedirect(route('key.new'));
        $this->get(route('admin.accounts'))->assertRedirect(route('key.new'));
        $this->get(route('key.new'))->assertOk()->assertSee('otpauth://totp/', false);
        $this->secret = session('new-key');

        $this->post(route('key.new'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse(SecondKey::has($this->admin));
        $this->post(route('key.new'), ['code' => $this->codeNow()])->assertRedirect(route('admin'));
        $this->get(route('admin'))->assertOk();
    }

    public function test_a_password_alone_opens_nothing(): void
    {
        SecondKey::save($this->admin, $this->secret);
        $this->password()->assertRedirect(route('key'));
        $this->assertGuest();
        $this->get(route('admin'))->assertRedirect(route('login'));
        $this->get(route('key'))->assertOk();
        $this->post(route('key'), ['code' => '12'])->assertSessionHasErrors('code');
        $this->assertGuest();

        $code = $this->codeNow();
        $this->post(route('key'), ['code' => $code])->assertRedirect();
        $this->assertAuthenticatedAs($this->admin);

        $this->password();                                                                      // somebody has looked over the shoulder
        $this->post(route('key'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_the_right_password_waits_only_five_minutes(): void
    {
        SecondKey::save($this->admin, $this->secret);
        $this->password();
        Carbon::setTestNow(now()->addMinutes(6));
        $this->post(route('key'), ['code' => $this->codeNow()])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_without_the_password_the_code_opens_nothing(): void
    {
        SecondKey::save($this->admin, $this->secret);
        $this->asGuest()->get(route('key'))->assertRedirect(route('login'));
        $this->post(route('key'), ['code' => $this->codeNow()])->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_five_wrong_codes_are_enough(): void
    {
        SecondKey::save($this->admin, $this->secret);
        $this->password();
        foreach (range(1, 5) as $try) {
            $this->post(route('key'), ['code' => '1']);
        }
        $this->post(route('key'), ['code' => $this->codeNow()])->assertSessionHasErrors('limit');
        $this->assertGuest();
    }

    public function test_the_secret_is_encrypted_and_the_server_can_disconnect_the_phone(): void
    {
        SecondKey::save($this->admin, $this->secret);
        $this->assertStringNotContainsString($this->secret, file_get_contents(\Storage::disk('local')->path('keys/'.$this->admin->id)));
        $this->artisan('admin:key', ['email' => $this->admin->email])->assertSuccessful();
        $this->assertFalse(SecondKey::has($this->admin));
    }

    public function test_families_and_doctors_log_in_as_before(): void
    {
        $member = $this->member();
        $this->asGuest()->post(route('login'), ['email' => $member->email, 'password' => 'secret123'])->assertRedirect(route('app'));
        $this->assertAuthenticatedAs($member);
    }
}
