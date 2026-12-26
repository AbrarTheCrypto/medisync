<?php

namespace Tests\Feature;

use App\Models\Invite;
use App\Models\Person;
use App\Models\User;
use App\Support\DemoWorld;
use Tests\TestCase;

/** Links that let someone help, and the link that hands a profile over to its real owner. */
class InviteTest extends TestCase
{
    private User $arif;

    private Person $father;

    protected function setUp(): void
    {
        parent::setUp();

        $this->arif = $this->person->owner;
        $this->father = $this->profileMadeBy($this->arif);
    }

    /** Arif makes a link. Gives back its address. */
    private function link(string $kind = 'helper', string $level = 'view'): string
    {
        $this->logInAs($this->arif)->post(route('invite.create', $this->father), ['kind' => $kind, 'level' => $level]);

        return session('link');
    }

    /** $choices: what the new owner allows, like [id of Arif => 'manage'] */
    private function accept(string $link, User $user, array $choices = [])
    {
        return $this->logInAs($user)->post($link, ['level' => $choices]);
    }

    /** What these users may do with the profile now. */
    private function levels(User ...$users): array
    {
        return array_map(fn ($user) => $this->father->fresh()->levelFor($user), $users);
    }

    public function test_a_helper_link_gives_the_chosen_permission_when_it_is_accepted(): void
    {
        [$tanvir, $rafi, $link] = [$this->member(), $this->member(), $this->link(level: 'view')];
        $this->logInAs($tanvir)->get($link)->assertOk()->assertSee('Abba');
        $this->assertSame([null], $this->levels($tanvir));   // looking at the link changes nothing

        $this->accept($link, $tanvir)->assertRedirect(route('today', $this->father));
        $this->accept($this->link(level: 'manage'), $rafi);
        $this->accept($this->link(level: 'view'), $rafi);    // a second link takes nothing away
        $this->assertSame(['view', 'manage'], $this->levels($tanvir, $rafi));
    }

    public function test_a_link_works_once_and_only_its_fingerprint_is_stored(): void
    {
        $link = $this->link();
        $this->assertSame(hash('sha256', basename($link)), Invite::first()->token_hash);
        $this->accept($link, $this->member());

        $this->accept($link, $second = $this->member())->assertNotFound();
        $this->get($link)->assertNotFound()->assertSee('This link has ended');
        $this->assertSame([null], $this->levels($second));
    }

    public function test_a_link_works_for_24_hours_or_until_it_is_cancelled(): void
    {
        [$first, $second] = [$this->link(), $this->link()];
        $this->delete(route('invite.cancel', [$this->father, Invite::latest('id')->first()]));

        $this->clockIs('2026-12-27 11:59');
        $this->logInAs($this->member())->get($first)->assertOk();
        $this->get($second)->assertNotFound();

        $this->clockIs('2026-12-27 12:01');
        $this->get($first)->assertNotFound();
        $this->post($first)->assertNotFound();
    }

    public function test_a_guest_logs_in_or_registers_first_and_then_sees_the_invitation(): void
    {
        $link = $this->link();

        $this->asGuest()->get($link)->assertRedirect(route('login'));
        $this->get(route('login'))->assertViewHas('invited', true);
        $this->post(route('login'), ['email' => $this->member()->email, 'password' => 'secret123'])->assertRedirect($link);

        $this->asGuest()->get($link);
        $this->post(route('register'), ['name' => 'Rafi', 'email' => 'rafi@example.com', 'password' => 'secret123', 'role' => 'member'])->assertRedirect($link);
        $this->assertSame(0, Person::where('is_sample', true)->count());             // who comes to help needs no example family
    }

    /** Arif loses the profile that he made. Nothing was chosen for Tanvir, so he may do nothing. A stranger cannot slip in. */
    public function test_the_new_owner_chooses_again_who_may_see_the_profile(): void
    {
        [$tanvir, $rafi] = [$this->helperOf($this->father, 'manage'), $this->helperOf($this->father, 'manage')];
        [$abba, $stranger, $old, $link] = [$this->member('Abba'), $this->member(), $this->link(level: 'manage'), $this->link('owner')];
        $page = $this->logInAs($abba)->get($link)->assertOk()->assertDontSee("level[$stranger->id]");
        foreach ([$tanvir, $rafi, $this->arif] as $helper) {
            $page->assertSeeInOrder(["level[$helper->id]\" value=\"manage", "level[$helper->id]\" value=\"view", "level[$helper->id]\" value=\"none"], false);
        }

        $choices = [$this->arif->id => 'none', $rafi->id => 'view', $stranger->id => 'manage'];
        $this->accept($link, $abba, $choices)->assertRedirect(route('today', $this->father));
        $this->assertSame(['owner', null, null, 'view', null], $this->levels($abba, $this->arif, $tanvir, $rafi, $stranger));
        $this->assertSame([[$this->person->id], [$this->father->id]], [$this->arif->people()->pluck('id')->all(), $rafi->people()->pluck('id')->all()]);
        $this->assertSame(['Me', 'Father'], array_map($this->father->refresh()->relationTo(...), [$abba, $this->arif]));       // the same profile
        $this->assertSame(['access.view', 'owner.joined', 'link.owner', 'link.manage'], $this->father->activities()->pluck('action')->all());
        $this->accept($old, $tanvir)->assertNotFound();      // links from before end as well
        $this->logInAs($abba)->post(route('invite.create', $this->father), ['kind' => 'owner'])->assertForbidden();
    }

    /** Arif tries his own link. Then his father could never take over his profile. */
    public function test_the_maker_cannot_become_the_owner_with_the_own_link(): void
    {
        $link = $this->link('owner');
        $this->get($link)->assertOk()->assertDontSee('Yes, this is me');
        $this->post($link)->assertForbidden();
        $this->assertNull($this->father->refresh()->owner_id);

        $this->accept($link, $this->member('Abba'))->assertRedirect(route('today', $this->father));       // it still works for him
    }

    public function test_practice_accounts_and_real_accounts_never_share_a_profile(): void
    {
        [$visitor, $link] = [DemoWorld::account(DemoWorld::build(), 'caregiver'), $this->link()];
        $this->logInAs($visitor)->get($link)->assertNotFound();
        $this->post($link)->assertNotFound();

        $mother = $visitor->people()->whereNull('owner_id')->first();
        $this->post(route('invite.create', $mother), ['kind' => 'owner']);
        $this->accept(session('link'), $this->arif)->assertNotFound();
        $this->assertNull($mother->refresh()->owner_id);
    }
}
