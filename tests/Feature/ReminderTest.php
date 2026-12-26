<?php

namespace Tests\Feature;

use App\Models\Device;
use App\Models\User;
use App\Support\Push;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Reminders on the phone: which phones are kept, what is due, and the signed note that wakes a phone. */
class ReminderTest extends TestCase
{
    private const PHONE = 'https://fcm.googleapis.com/fcm/send/phone';

    protected function setUp(): void
    {
        parent::setUp();

        $this->medicine(['morning' => 0]);                   // one tablet at 22:00
        Http::fake([
            '*/404' => Http::response(status: 404), '*/410' => Http::response(status: 410),
            '*/broken' => Http::failedConnection(), '*' => Http::response(status: 201),
        ]);
    }

    private function remindMe(?string $address = self::PHONE)
    {
        return $this->postJson(route('reminders.store'), ['address' => $address]);
    }

    /** What the phone of this user hears when it asks at this time */
    private function dueAt(string $time, ?User $user = null): array
    {
        $this->clockIs($time);

        return $this->logInAs($user ?? $this->person->owner)->getJson(route('reminders.due'))->assertOk()->json();
    }

    /** The command that runs every minute */
    private function send(string $time, int $phones): void
    {
        $this->clockIs($time);
        $this->artisan('reminders:send')->expectsOutput("$phones phones reminded")->run();
    }

    public function test_a_phone_belongs_to_the_last_account_that_used_it_and_can_be_turned_off(): void
    {
        $this->remindMe('https://web.push.apple.com/arif');
        $this->remindMe();
        $this->logInAs($father = $this->member())->remindMe()->assertCreated();
        $this->assertSame([$this->person->owner_id, $father->id], Device::pluck('user_id')->all());

        $this->delete(route('reminders.destroy'))->assertRedirect();
        $this->assertSame([$this->person->owner_id], Device::pluck('user_id')->all());
    }

    /** Or somebody could make our server send thousands of messages. */
    public function test_one_account_keeps_its_five_newest_phones(): void
    {
        $this->logInAs($this->member())->remindMe('https://fcm.googleapis.com/other');
        $this->logInAs($this->person->owner);
        collect(range(1, 7))->each(fn ($n) => $this->remindMe("https://fcm.googleapis.com/$n")->assertCreated());

        $this->assertSame(['other', '3', '4', '5', '6', '7'], Device::orderBy('id')->pluck('address')->map(basename(...))->all());
    }

    #[DataProvider('addresses')]
    public function test_our_server_calls_only_the_four_push_services(int $status, ?string $address): void
    {
        $this->remindMe($address)->assertStatus($status);
        $this->assertDatabaseCount('devices', $status === 201 ? 1 : 0);
    }

    public static function addresses(): array
    {
        return [
            'Chrome' => [201, self::PHONE], 'Firefox' => [201, 'https://updates.push.services.mozilla.com/wpush/v2/abc'],
            'Safari' => [201, 'https://web.push.apple.com/abc'], 'Edge' => [201, 'https://wns2-pn1p.notify.windows.com/w/?token=abc'],
            'nothing' => [422, null], 'not encrypted' => [422, 'http://fcm.googleapis.com/abc'], 'this server' => [422, 'https://127.0.0.1/admin'],
            'the name at the end' => [422, 'https://evil.example/fcm.googleapis.com'], 'at the front' => [422, 'https://fcm.googleapis.com.evil.example/'],
            'another port' => [422, 'https://fcm.googleapis.com:8443/abc'], 'a user name' => [422, 'https://me@fcm.googleapis.com/abc'],
        ];
    }

    public function test_a_medicine_is_due_for_ten_minutes_until_it_is_taken(): void
    {
        $reminder = ['title' => 'Arif: Night medicine 💊', 'text' => 'Metformin 500 mg', 'url' => route('today', $this->person)];
        $this->assertSame([[], [$reminder], []], array_map($this->dueAt(...), ['21:59', '22:09', '22:10']));

        $this->taken($this->person->medicines()->first(), 'night');
        $this->assertSame([], $this->dueAt('22:09'));
        $this->medicine(['name' => 'Calcium', 'morning' => 0]);
        $this->assertSame(['Calcium'], array_column($this->dueAt('22:09'), 'text'));     // and not the one that was taken
    }

    public function test_a_low_sugar_has_to_be_measured_again_until_it_is_good(): void
    {
        $this->sugar(3.2);
        $again = $this->sugar(3.5)->measureAgainAt()->format('H:i');

        $this->assertSame([route('reading.create', [$this->person, 'type' => 'sugar'])], array_column($this->dueAt($again), 'url'));
    }

    /** Rafi looks after Arif and his mother, Mitu may only look. */
    public function test_helpers_are_reminded_of_everyone_they_may_manage(): void
    {
        [$rafi, $mitu] = [$this->helperOf($this->person, 'manage'), $this->helperOf($this->person, 'view')];
        $mother = $this->profileOf($this->member('Mother'));
        $mother->accesses()->create(['user_id' => $rafi->id, 'level' => 'manage']);
        $this->medicine(person: $mother);

        $this->assertSame(['Arif: Night medicine 💊', 'Mother: Night medicine 💊'], array_column($this->dueAt('22:00', $rafi), 'title'));
        $this->assertSame([], $this->dueAt('22:00', $mitu));
    }

    public function test_a_phone_is_woken_up_once_also_when_the_server_was_busy(): void
    {
        $this->remindMe();

        $this->send('21:55', phones: 0);
        $this->send('22:04', phones: 1);
        $this->send('22:05', phones: 0);
    }

    /** After it is opened again the reminders go on by themselves. */
    public function test_the_phone_of_a_blocked_account_is_not_woken_up(): void
    {
        $this->remindMe();
        $this->person->owner->forceFill(['blocked_at' => now()])->save();
        $this->send('22:00', phones: 0);

        $this->person->owner->forceFill(['blocked_at' => null])->save();
        $this->send('2026-12-27 22:00', phones: 1);
    }

    /** The server and the phone may ask a little later than midnight. */
    public function test_a_tablet_of_23_59_is_not_forgotten(): void
    {
        $this->person->update(['night_time' => '23:59']);
        $this->remindMe();

        $this->send('23:58', phones: 0);
        $this->send('2026-12-27 00:01', phones: 1);
        $this->assertCount(1, $this->dueAt('2026-12-27 00:05'));
    }

    /** Every minute, every hour and every week. The last one removes the old counters of the limits. */
    public function test_the_server_runs_its_three_commands_by_itself(): void
    {
        foreach (['reminders:send' => '* * * * *', 'demo:clean' => '0 * * * *', 'cache:clear' => '0 0 * * 0'] as $command => $when) {
            $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains($event->command, $command));
            $this->assertSame($when, $event->expression);
        }
    }

    /** 404 and 410 mean that the app was removed from the phone. No answer can be a short trouble. */
    public function test_a_phone_that_is_gone_is_forgotten_and_none_stops_the_others(): void
    {
        Exceptions::fake();                                  // keeps the broken line out of the log
        array_map($this->remindMe(...), $phones = array_map(fn ($name) => 'https://fcm.googleapis.com/'.$name, ['404', '410', 'broken', 'last']));

        $this->send('22:00', phones: 4);

        Http::assertSent(fn ($request) => $request->url() === $phones[3]);
        $this->assertSame([$phones[2], $phones[3]], Device::pluck('address')->all());
    }

    /** The push service checks the note with our public key. So does this test. */
    public function test_the_note_is_signed_with_our_key_and_holds_no_health_data(): void
    {
        $this->remindMe();
        $this->send('22:00', phones: 1);
        [$request] = Http::recorded()->first();
        $this->assertSame([self::PHONE, 'POST', '', ['900']], [$request->url(), $request->method(), $request->body(), $request->header('TTL')]);

        preg_match('/^vapid t=(.+)\.(.+)\.(.+), k=(.+)$/', $request->header('Authorization')[0], $parts);
        [, $head, $claims, $signature, $key] = $parts;
        $decode = fn (string $text) => base64_decode(strtr($text, '-_', '+/'));
        $wanted = ['aud' => 'https://fcm.googleapis.com', 'exp' => now()->addHours(12)->timestamp, 'sub' => config('app.url')];
        $this->assertEquals($wanted, json_decode($decode($claims), true));
        $this->assertSame(Push::publicKey(), $key);

        $start = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200');       // the same for every key of this kind
        $pem = "-----BEGIN PUBLIC KEY-----\n".base64_encode($start.$decode($key))."\n-----END PUBLIC KEY-----";
        $this->assertSame(1, openssl_verify("$head.$claims", $this->packed($decode($signature)), $pem, OPENSSL_ALGO_SHA256));
    }

    /** OpenSSL wants the two numbers of a signature one after the other, each with its length in front. */
    private function packed(string $signature): string
    {
        $numbers = '';

        foreach (str_split($signature, 32) as $number) {
            $number = ltrim($number, "\0");
            $number = ord($number) > 127 ? "\0".$number : $number;                  // or it would count as a negative number
            $numbers .= "\x02".chr(strlen($number)).$number;
        }

        return "\x30".chr(strlen($numbers)).$numbers;
    }
}
