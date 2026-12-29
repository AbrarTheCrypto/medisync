<?php

namespace Tests\Feature;

use App\Models\BloodAnswer;
use App\Models\BloodRequest;
use App\Models\Donor;
use App\Models\User;
use App\Support\BloodBank;
use App\Support\BloodGroup;
use App\Support\DemoWorld;
use App\Support\Reminders;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The blood bank. Arif asks for B+ blood in Dhaka, Rafi has a donor card that fits. */
class BloodTest extends TestCase
{
    private const FAMILY = '01711111111';

    private const DONOR = '01822222222';

    private User $arif;

    private User $rafi;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arif = $this->person->owner;
        $this->arif->update(['name' => 'Md. Arif Rahman']);
        $this->rafi = $this->member('Rafi Hossain');
    }

    private function card(array $more = [], ?User $user = null): Donor
    {
        return ($user ?? $this->rafi)->donor()->create(['blood_group' => 'B+', 'district' => 'Dhaka', 'phone' => self::DONOR, ...$more])->refresh();
    }

    private function need(array $more = [], ?User $user = null): BloodRequest
    {
        $need = ($user ?? $this->arif)->bloodRequests()->make([...$this->form(), ...Arr::except($more, 'closed_at')]);
        $need->forceFill(Arr::only($more, 'closed_at'))->save();

        return $need->refresh();
    }

    private function form(array $more = []): array
    {
        return ['blood_group' => 'B+', 'bags' => 2, 'hospital' => 'Shapla Hospital', 'district' => 'Dhaka', 'needed_on' => '2026-12-28', 'phone' => self::FAMILY, 'note' => 'Operation', ...$more];
    }

    private function answer(BloodRequest $need, ?User $user = null)
    {
        return $this->logInAs($user ?? $this->rafi)->post(route('blood.answer', $need->id));
    }

    /** The page of this user, as text */
    private function page(?User $user): string
    {
        return ($user ? $this->logInAs($user) : $this->asGuest())->get(route('blood'))->assertOk()->getContent();
    }

    private function assertNoNumbers(?User $user, string $who): void
    {
        foreach ([self::FAMILY, self::DONOR, num(self::FAMILY), 'Rahman', 'Hossain'] as $secret) {
            $this->assertStringNotContainsString($secret, $this->page($user), "$who sees $secret");
        }
    }

    public function test_a_family_asks_a_donor_says_yes_and_both_can_call(): void
    {
        $this->card();
        $this->get(route('blood', ['need' => 'B+']))->assertOk()->assertSee('value="B+" checked', false);
        $this->post(route('blood.ask'), $this->form(['phone' => '+880 1711-111111', 'bags' => '২']))->assertRedirect(route('blood'));
        $need = BloodRequest::sole();
        $this->assertSame([$this->arif->id, 2, '+8801711111111'], [$need->user_id, (int) $need->bags, $need->phone]);
        $this->assertStringContainsString('who see this now: 1', $this->page($this->arif));

        $before = $this->page($this->rafi);
        foreach (['Blood group B+', '2 bags, Shapla Hospital', '28 December', 'Operation'] as $help) {
            $this->assertStringContainsString($help, $before);
        }
        $this->assertStringNotContainsString('1711', $before);
        $this->assertStringNotContainsString('Arif', $before);

        $this->answer($need)->assertRedirect(route('blood'));
        $this->answer($need);                                // a second tap changes nothing
        $this->assertDatabaseCount('blood_answers', 1);
        $this->assertStringContainsString('Arif waits for your call', $this->page($this->rafi));
        $this->assertStringContainsString('tel:+8801711111111', $this->page($this->rafi));
        $this->assertStringContainsString('Rafi can give', $this->page($this->arif));
        $this->assertStringContainsString('tel:'.self::DONOR, $this->page($this->arif));
        $this->assertStringNotContainsString('Hossain', $this->page($this->arif));
    }

    public function test_a_phone_number_is_never_shown_to_somebody_who_has_no_right_to_see_it(): void
    {
        $need = $this->need();
        $this->card();
        $this->card(['phone' => '01833333333'], $other = $this->member('Mitu'));     // fits too, but did not answer
        $this->answer($need);
        $visitors = ['a guest' => null, 'a member' => $this->member(), 'a doctor' => $this->user('doctor'), 'the admin' => $this->user('admin'), 'another donor' => $other];

        foreach ($visitors as $who => $user) {
            $this->assertNoNumbers($user, $who);
        }

        $this->logInAs($this->rafi)->delete(route('blood.take-back', $need->id));
        $this->assertStringNotContainsString(self::FAMILY, $this->page($this->rafi));
        $this->assertStringNotContainsString(self::DONOR, $this->page($this->arif));

        $this->answer($need);
        $this->logInAs($this->arif)->post(route('blood.close', $need->id));          // the blood is there
        $this->assertStringNotContainsString(self::FAMILY, $this->page($this->rafi));
        $this->assertStringNotContainsString(self::DONOR, $this->page($this->arif));
    }

    /** Each of these gets the same answer as for a request that does not exist. */
    #[DataProvider('misfits')]
    public function test_only_a_donor_who_fits_is_asked_and_can_answer(array $card, array $need = []): void
    {
        $need = $this->need($need);
        $card && $this->card($card);

        $this->assertStringNotContainsString('Shapla Hospital', $this->page($this->rafi));
        $this->assertSame(0, BloodBank::donorsFor($need)->count());
        $this->answer($need)->assertRedirect(route('blood'));
        $this->assertDatabaseCount('blood_answers', 0);
        $this->assertStringNotContainsString(self::FAMILY, $this->page($this->rafi));
    }

    public static function misfits(): array
    {
        return [
            'no card' => [[]], 'another group' => [['blood_group' => 'A+']], 'AB+ gives only to AB+' => [['blood_group' => 'AB+']],
            'another district' => [['district' => 'Sylhet']], 'paused' => [['is_ready' => false]], 'gave 119 days ago' => [['last_given_on' => '2026-08-29']],
        ];
    }

    #[DataProvider('overRequests')]
    public function test_nobody_can_answer_when_the_request_is_over(array $over): void
    {
        $this->card();
        $this->answer($need = $this->need($over));

        $this->assertDatabaseCount('blood_answers', 0);
        $this->assertNoNumbers($this->member(), 'a member');
        $this->assertStringNotContainsString(self::FAMILY, $this->page($this->rafi));
        $this->assertStringNotContainsString('Shapla Hospital', $this->page($this->arif));
        $this->logInAs($this->arif)->post(route('blood.close', $need->id))->assertNotFound();
    }

    public static function overRequests(): array
    {
        return ['closed' => [['closed_at' => '2026-12-26 11:00']], 'the day has passed' => [['needed_on' => '2026-12-25']]];
    }

    public function test_nobody_can_answer_the_own_request_or_one_of_another_room(): void
    {
        $this->card(user: $this->arif);
        $this->answer($this->need(), $this->arif);

        $this->card();
        $this->arif->forceFill(['demo_room' => 'room'])->save();
        $this->answer(BloodRequest::first());
        $this->rafi->forceFill(['demo_room' => 'other'])->save();
        $this->answer(BloodRequest::first());

        $this->assertDatabaseCount('blood_answers', 0);
        $this->assertStringNotContainsString('Shapla Hospital', $this->page($this->rafi));
    }

    /** The list of a donor and the number that the family sees come from two queries. They must always agree. */
    public function test_the_rule_is_the_same_from_both_sides(): void
    {
        $donors = array_map(fn ($group) => $this->card(['blood_group' => $group], $this->member()), BloodGroup::groups());
        $donors[] = $this->card(['last_given_on' => '2026-08-28']);                  // 120 days ago is long enough
        $donors[] = $this->card(['last_given_on' => '2026-08-29'], $this->member());
        $donors[] = $this->card(['is_ready' => false], $this->member());
        $needs = array_map(fn ($group) => $this->need(['blood_group' => $group]), BloodGroup::groups());

        foreach ($donors as $donor) {
            foreach ($needs as $need) {
                $this->assertSame(BloodBank::donorsFor($need)->whereKey($donor->id)->exists(), BloodBank::requestsFor($donor)->whereKey($need->id)->exists());
            }
        }
        $this->assertSame([5, 1], [BloodBank::donorsFor($needs[1])->count(), BloodBank::donorsFor($needs[7])->count()]);
    }

    public function test_nobody_can_change_anything_of_another_account(): void
    {
        $this->card();
        $this->answer($need = $this->need());
        $stranger = $this->member('Mitu');
        $this->card(['phone' => '01833333333'], $stranger);

        $this->logInAs($stranger)->post(route('blood.close', $need->id))->assertNotFound();
        $this->delete(route('blood.take-back', $need->id));
        $this->patch(route('donor.tap'), ['tap' => 'pause', 'user_id' => $this->rafi->id, 'id' => $this->rafi->donor->id]);
        $this->put(route('donor.save'), ['blood_group' => 'O-', 'district' => 'Sylhet', 'phone' => '01833333333', 'user_id' => $this->rafi->id]);
        $this->post(route('blood.ask'), $this->form(['user_id' => $this->arif->id, 'closed_at' => '2026-12-26']));
        $this->delete(route('donor.delete'));

        $this->assertNull($need->refresh()->closed_at);
        $this->assertSame([$this->rafi->donor->id], BloodAnswer::pluck('donor_id')->all());
        $this->assertSame([['B+', true]], Donor::all()->map(fn ($card) => [$card->blood_group, $card->is_ready])->all());
        $this->assertSame([$this->arif->id, $stranger->id], BloodRequest::pluck('user_id')->all());
        $this->assertNull(BloodRequest::latest('id')->first()->closed_at);
    }

    public function test_guests_doctors_and_the_admin_can_not_use_it(): void
    {
        $need = $this->need();
        $forms = [['post', route('blood.ask')], ['post', route('blood.close', $need->id)], ['post', route('blood.answer', $need->id)],
            ['delete', route('blood.take-back', $need->id)], ['put', route('donor.save')], ['patch', route('donor.tap')], ['delete', route('donor.delete')]];

        foreach ($forms as [$method, $address]) {
            $this->asGuest()->call($method, $address, $this->form())->assertRedirect(route('login'));
            $this->logInAs($this->user('doctor'))->call($method, $address, $this->form())->assertForbidden();
            $this->logInAs($this->user('admin'))->call($method, $address, $this->form())->assertForbidden();
        }
        $this->get(route('blood', ['need' => 'B+']))->assertOk()->assertDontSee('name="phone"', false);
    }

    public function test_three_open_requests_and_five_in_a_day_are_enough(): void
    {
        collect(['2026-12-26', '2026-12-28', '2027-01-25'])->each(fn ($day) => $this->post(route('blood.ask'), $this->form(['needed_on' => $day, 'note' => 'Operation 28.12.2026']))->assertSessionHasNoErrors());
        $this->post(route('blood.ask'), $this->form())->assertSessionHasErrors('blood_group');

        BloodRequest::query()->update(['closed_at' => now()]);
        collect([1, 1, 2, 2])->each(fn ($bags) => $this->post(route('blood.ask'), $this->form(['bags' => $bags]))->assertSessionHasNoErrors());
        $this->assertDatabaseCount('blood_requests', 5);     // the same one again was only a second tap
        $this->post(route('blood.ask'), $this->form(['bags' => 3]))->assertSessionHasErrors('blood_group');
        $this->clockIs('2026-12-27 12:01');
        $this->post(route('blood.ask'), $this->form())->assertSessionHasNoErrors();
    }

    /** Nobody can collect phone numbers by saying yes to everything. */
    public function test_answers_have_a_limit_in_an_hour(): void
    {
        $this->card();
        $need = $this->need();
        $this->logInAs($this->rafi);
        collect(range(1, 20))->each(fn () => $this->post(route('blood.answer', $need->id))->assertSessionHasNoErrors());

        $this->post(route('blood.answer', $need->id))->assertSessionHasErrors('limit');
        $this->post(route('blood.ask'), $this->form())->assertSessionHasErrors('limit');
    }

    #[DataProvider('mistakes')]
    public function test_wrong_input_is_refused_and_explained_in_bangla(string $form, string $field, mixed $wrong): void
    {
        app()->setLocale('bn');
        $this->call($form === 'donor.save' ? 'put' : 'post', route($form), $this->form([$field => $wrong]))->assertSessionHasErrors($field);

        $this->assertSame([], preg_grep('/[a-z]{3}/', session('errors')->all()));
        $this->assertSame([0, 0], [BloodRequest::count(), Donor::count()]);
    }

    public static function mistakes(): array
    {
        $wrong = [
            'blood_group' => ['', 'C+', 'b+', ['B+']], 'district' => ['', 'Paris', 'ঢাকা'], 'phone' => ['', '999', '16263', '02-9876543', '017123456789', 'call me', '01711111111;1'],
            'bags' => ['', 0, 11, 1.5, 'two'], 'needed_on' => ['', '2026-12-25', '2027-01-26', 'tomorrow', '26.12.2026'],
            'hospital' => ['', 'x'.str_repeat('a', 120), 'Call 01711-111111', '০১৭১১ ১১১১১১'], 'note' => [str_repeat('a', 201), 'My number: 017 11 11 11 11'],
        ];
        $cases = ['the card, tomorrow' => ['donor.save', 'last_given_on', '2026-12-27'], 'the card, no date' => ['donor.save', 'last_given_on', 'x'], 'the card, no group' => ['donor.save', 'blood_group', 'x']];
        foreach ($wrong as $field => $values) {
            foreach ($values as $i => $value) {
                $cases["$field $i"] = ['blood.ask', $field, $value];
            }
        }

        return $cases;
    }

    public function test_strange_addresses_and_texts_never_break_the_page(): void
    {
        $this->card(user: $this->arif);
        $this->need(['hospital' => '<script>alert(1)</script>', 'note' => '"><img src=x>'], $this->rafi);
        $this->get(route('blood'))->assertOk()->assertDontSee('<script>alert', false)->assertDontSee('<img src=x', false);

        foreach (['/blood?group=X', '/blood?group[]=B', '/blood?need[]=B', '/blood?need=%3Cb%3E', '/blood?give'] as $address) {
            $this->get($address)->assertOk()->assertDontSee('<b>"', false);
        }
        $this->post('/blood/requests/99999999999999999999/answer')->assertRedirect(route('blood'));
        $this->post('/blood/requests/x/close')->assertNotFound();
        $this->patch(route('donor.tap'), ['tap' => 'delete'])->assertSessionHasErrors('tap');
    }

    public function test_the_card_can_rest_pause_change_and_go(): void
    {
        $save = fn (array $more = []) => $this->logInAs($this->rafi)->put(route('donor.save'), [...Arr::only($this->form(), ['blood_group', 'district']), 'phone' => self::DONOR, ...$more])->assertSessionHasNoErrors();
        $tap = fn (string $tap) => $this->logInAs($this->rafi)->patch(route('donor.tap'), ['tap' => $tap])->assertSessionHasNoErrors();
        $asked = fn () => str_contains($this->page($this->rafi), 'Shapla Hospital');
        $need = $this->need();

        $save();
        $this->assertTrue($asked());
        $tap('pause');
        $this->assertFalse($asked());
        $tap('ready');
        $this->answer($need);
        $save(['phone' => '01944444444']);
        $this->assertDatabaseCount('blood_answers', 1);
        $save(['district' => 'Sylhet']);                     // what was promised with the old card does not count any more
        $this->assertDatabaseCount('blood_answers', 0);
        $save();
        $tap('gave');
        $this->assertStringContainsString('You can give again from 25 April', $this->page($this->rafi));
        $this->clockIs('2027-04-24 23:59');
        $this->assertFalse($this->rafi->donor()->first()->canGiveNow());
        $this->clockIs('2027-04-25 00:01');
        $this->assertTrue($this->rafi->donor()->first()->canGiveNow());

        $this->logInAs($this->rafi)->delete(route('donor.delete'));
        $this->assertDatabaseCount('donors', 0);
    }

    public function test_deleting_an_account_removes_the_card_the_requests_and_the_answers(): void
    {
        $this->card();
        $this->card(user: $this->arif);
        $this->answer($this->need());
        $this->answer($this->need(user: $this->rafi), $this->arif);

        $this->logInAs($this->rafi)->delete(route('account.destroy'), ['confirm_password' => 'secret123'])->assertRedirect(route('home'));
        $this->assertSame([[$this->arif->id], [$this->arif->id], 0], [Donor::pluck('user_id')->all(), BloodRequest::pluck('user_id')->all(), BloodAnswer::count()]);
    }

    public function test_the_phone_of_a_donor_is_reminded_once_of_a_new_request_that_fits(): void
    {
        $this->card();
        $this->need(['blood_group' => 'A+']);
        $this->need();
        $due = fn (string $from, string $to) => Reminders::between($this->rafi->fresh(), now()->setTimeFromTimeString($from), now()->setTimeFromTimeString($to))->all();

        $this->assertSame([['title' => 'B+ blood is needed', 'text' => 'Shapla Hospital, 28 December', 'url' => route('blood')]], $due('11:59', '12:00'));
        $this->assertSame([], $due('12:01', '12:02'));
        $this->assertStringNotContainsString('1711', json_encode($due('11:59', '12:00')));

        Http::fake(['*' => Http::response(status: 201)]);
        foreach ([$this->arif, $this->rafi] as $n => $user) {
            $user->devices()->create(['address' => "https://fcm.googleapis.com/$n", 'address_hash' => $n]);
        }
        $this->artisan('reminders:send')->expectsOutput('1 phones reminded')->run();
        $this->logInAs($this->rafi)->getJson(route('reminders.due'))->assertOk()->assertJsonPath('0.title', 'B+ blood is needed');

        $this->rafi->donor->update(['is_ready' => false]);
        $this->assertSame([], $due('11:59', '12:00'));
    }

    /** Two of everything: a slow query loop shows up only then. The own group comes first. */
    public function test_the_lists_are_sorted_and_the_demo_shows_something_to_every_role(): void
    {
        $this->card();
        $this->card(['blood_group' => 'O+'], $second = $this->member('Mitu'));
        $needs = [$this->need(['blood_group' => 'AB+', 'needed_on' => '2026-12-26']), $this->need(), $this->need(['needed_on' => '2026-12-27'])];
        $this->logInAs($this->rafi)->get(route('blood'))->assertViewHas('nearby', fn ($list) => $list->pluck('id')->all() === [$needs[2]->id, $needs[1]->id, $needs[0]->id]);
        foreach ([$this->rafi, $second] as $donor) {
            $this->answer($needs[1], $donor);
            $this->answer($needs[2], $donor);
            $this->page($donor);
        }
        $this->assertStringContainsString('Mitu can give', $this->page($this->arif));

        [$room, $other] = [DemoWorld::build(), DemoWorld::build()];
        $page = $this->logInAs($son = DemoWorld::account($room, 'caregiver'))->get(route('blood'))->assertOk()->assertSee(['Rakib can give', 'Doyel Hospital']);
        $this->assertSame([1, 1, 2], [$page->viewData('nearby')->count(), $page->viewData('mine')->count(), BloodBank::donorsFor($page->viewData('mine')->first())->count()]);
        $father = $son->people()->first();
        $this->logInAs(DemoWorld::account($room, 'parent'))->get(route('emergency', $father))->assertSee('Blood group B+, blood is needed')->assertSee(route('blood', ['need' => 'B+']));
        $this->assertSame([], preg_grep('/^010000000\d\d$/', [...$son->donor()->pluck('phone'), ...$son->bloodRequests()->pluck('phone')], PREG_GREP_INVERT));

        $stranger = DemoWorld::account($other, 'caregiver')->donor;
        $this->assertNotContains($room, BloodBank::requestsFor($stranger)->with('user')->get()->pluck('user.demo_room'));
        $this->assertStringNotContainsString('Doyel Hospital', $this->page($this->rafi));       // a real donor
    }
}
