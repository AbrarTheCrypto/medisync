<?php

namespace Tests\Feature;

use App\Mail\Letter;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** An account that was opened without a code can not reach other people before its address is proven. */
class AddressTest extends TestCase
{
    private User $arif;

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->arif = $this->person->owner;
    }

    private function code(): ?string
    {
        return Mail::sent(Letter::class)->last()?->code;
    }

    public function test_he_gets_a_code_and_comes_back_to_what_he_wanted(): void
    {
        $this->from(route('family', $this->person))->post(route('invite.create', $this->person), ['kind' => 'helper', 'level' => 'view'])->assertRedirect(route('address'));
        $this->assertDatabaseCount('invites', 0);
        $this->get(route('address'))->assertOk()->assertSee($this->arif->email);
        $this->post(route('address'), ['email' => $this->arif->email])->assertRedirect(route('address.code'));
        $this->get(route('address.code'))->assertOk()->assertDontSee($this->code());

        $this->post(route('address.code'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertFalse($this->arif->fresh()->isKnown());
        $this->post(route('address.code'), ['code' => $this->code()])->assertRedirect(route('family', $this->person));
        $this->assertTrue($this->arif->fresh()->isKnown());
        $this->logInAs($this->arif)->get(route('address'))->assertRedirect(route('account'));   // done, there is nothing to prove any more
    }

    public function test_a_wrong_address_is_corrected_on_the_way(): void
    {
        $this->post(route('address'), ['email' => 'Arif.new@example.com']);
        $this->assertNotSame('arif.new@example.com', $this->arif->fresh()->email);              // not before the code
        $this->post(route('address.code'), ['code' => $this->code()])->assertRedirect(route('account'));
        $this->assertSame('arif.new@example.com', $this->arif->fresh()->email);
    }

    public function test_the_address_of_somebody_else_stays_his(): void
    {
        $rafi = $this->member('Rafi');
        $this->post(route('address'), ['email' => $rafi->email])->assertRedirect(route('address.code'));
        $this->get(route('address.code'))->assertOk();                                          // the page tells nothing
        $this->assertNull($this->code());                                                       // and the mail to Rafi has no code
        foreach (['none', '', '000000'] as $guess) {
            $this->post(route('address.code'), ['code' => $guess])->assertSessionHasErrors('code');
        }
        $this->assertNotSame($rafi->email, $this->arif->fresh()->email);
    }

    /** Two accounts want the same address, and both have a code. The first one gets it. */
    public function test_somebody_was_faster(): void
    {
        $this->post(route('address'), ['email' => 'Both@example.com'])->assertRedirect(route('address.code'));
        $this->member('Rafi')->forceFill(['email' => 'both@example.com'])->save();
        $this->post(route('address.code'), ['code' => $this->code()])->assertRedirect(route('address'))->assertSessionHasErrors('email');
        $this->assertFalse($this->arif->fresh()->isKnown());
    }

    public function test_the_app_itself_works_without_a_proven_address(): void
    {
        $this->post(route('reading.store', $this->person), ['type' => 'bp', 'systolic' => 131, 'diastolic' => 84])->assertRedirect();
        $this->assertDatabaseCount('readings', 1);
        $this->get(route('account'))->assertOk()->assertSee('Nobody has shown yet that this address is yours.');
    }
}
