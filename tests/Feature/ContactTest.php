<?php

namespace Tests\Feature;

use App\Mail\Letter;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** "Write to us": a mail to the people who run the site. */
class ContactTest extends TestCase
{
    private const TEXT = 'The bell does not ring on my phone.';

    protected function setUp(): void
    {
        parent::setUp();
        config(['mail.default' => 'smtp', 'app.support' => 'team@example.com']);
        Mail::fake();
        $this->asGuest();
    }

    public function test_a_message_goes_to_the_team_and_the_answer_leads_to_the_writer(): void
    {
        $this->get(route('home'))->assertSee(route('contact'));
        $this->get(route('contact'))->assertOk();
        $this->post(route('contact'), ['email' => 'rafi@example.com', 'message' => self::TEXT])->assertRedirect(route('contact'))->assertSessionHas('done');

        Mail::assertSent(Letter::class, function ($mail) {
            return $mail->hasTo('team@example.com') && $mail->hasReplyTo('rafi@example.com')
                && preg_match('/^\S+ #[A-Z0-9]{5}: The bell does not ring/', $mail->envelope()->subject)
                && str_contains($mail->render(), 'Nobody has checked if this address is right');
        });
    }

    public function test_an_account_does_not_type_an_address(): void
    {
        $this->logInAs($this->person->owner)->post(route('contact'), ['email' => 'somebody.else@example.com', 'message' => self::TEXT]);
        Mail::assertSent(Letter::class, fn ($mail) => $mail->hasReplyTo($this->person->owner->email));
    }

    /** On the day of a presentation many people write. One mailbox gets five mails an hour, but the team gets more. */
    public function test_a_whole_class_can_write_within_an_hour(): void
    {
        foreach (range(1, 31) as $n) {
            $answer = $this->withServerVariables(['REMOTE_ADDR' => "10.0.$n.1"])->post(route('contact'), ['email' => "a$n@example.com", 'message' => self::TEXT]);
            $n <= 30 ? $answer->assertSessionHasNoErrors() : $answer->assertSessionHasErrors('limit');
        }
        Mail::assertSentCount(30);
    }

    public function test_programs_and_empty_messages_send_nothing(): void
    {
        $this->post(route('contact'), ['email' => 'rafi@example.com', 'message' => self::TEXT, 'website' => 'https://spam.example'])->assertSessionHas('done');
        $this->post(route('contact'), ['email' => 'rafi@example.com', 'message' => 'Hi'])->assertSessionHasErrors('message');
        $this->post(route('contact'), ['message' => self::TEXT])->assertSessionHasErrors('email');
        Mail::assertNothingSent();
    }

    public function test_without_a_mail_service_or_an_address_of_the_team_the_page_is_not_there(): void
    {
        config(['app.support' => null]);
        $this->get(route('contact'))->assertNotFound();
        $this->get(route('home'))->assertDontSee(route('contact'));
        config(['app.support' => 'team@example.com', 'mail.default' => 'array']);
        $this->post(route('contact'), ['email' => 'rafi@example.com', 'message' => self::TEXT])->assertNotFound();
    }
}
