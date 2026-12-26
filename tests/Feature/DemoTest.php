<?php

namespace Tests\Feature;

use App\Models\Decision;
use App\Models\Reading;
use App\Models\User;
use App\Support\DemoWorld;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** The practice rooms: every visitor gets an own world with invented people and four roles. */
class DemoTest extends TestCase
{
    /** The four things that the first page promises, one after the other, in one browser. */
    public function test_what_one_role_does_the_others_see(): void
    {
        $this->post(route('demo', 'caregiver'))->assertRedirect(route('app'));
        $father = auth()->user()->people()->first();
        $this->post(route('reading.store', $father), ['type' => 'bp', 'systolic' => 127, 'diastolic' => 71]);

        // The father sees the reading of his son and takes back a permission.
        $this->post(route('demo', 'parent'))->assertRedirect(route('app'));
        $this->get(route('today', $father))->assertOk()->assertSee('127');
        $this->delete(route('access.remove', [$father, $father->accesses()->where('level', 'view')->first()]))->assertSessionHasNoErrors();

        $this->post(route('demo', 'doctor'))->assertRedirect(route('desk'));
        $question = $this->get(route('desk'))->viewData('waiting')->first();
        $this->post(route('desk.answer', $question), ['advice' => 'Take it after breakfast.'])->assertSessionHasNoErrors();

        // The admin checks the papers of a new doctor. After that the son can ask him.
        $this->post(route('demo', 'admin'))->assertRedirect(route('admin'));
        $new = $this->get(route('admin'))->viewData('pending')->first();
        $this->post(route('admin.decide', $new), ['status' => 'verified']);
        $this->post(route('demo', 'caregiver'));
        $this->assertContains($new->id, $this->get(route('checkups', $father))->viewData('doctors')->pluck('doctor.id'));
    }

    public function test_the_father_sees_the_easy_screen(): void
    {
        $this->followingRedirects()->post(route('demo', 'parent'))->assertOk()->assertViewIs('people.easy');
    }

    public function test_every_visitor_has_one_room_and_gets_a_new_one_when_it_is_gone(): void
    {
        $rooms = fn () => User::whereNotNull('demo_room')->distinct()->count('demo_room');
        collect(DemoWorld::ROLES)->each(fn ($role) => $this->post(route('demo', $role)));
        $this->assertSame(1, $rooms());
        $this->asGuest()->post(route('demo', 'caregiver'));
        $this->assertSame(2, $rooms());

        $this->clockIs('2026-12-27 12:01');
        DemoWorld::clean();
        $this->app['auth']->forgetGuards();
        $this->get(route('app'))->assertRedirect(route('login'));
        $this->followingRedirects()->post(route('demo', 'caregiver'))->assertOk()->assertSee('Karim Rahman');
    }

    /** The visitor plays the admin and tries the button on one of his other roles. */
    public function test_a_blocked_account_of_the_room_opens_again_with_its_own_button(): void
    {
        $this->post(route('demo', 'admin'));
        $arif = DemoWorld::account(session('demo_room'), 'caregiver');
        $this->post(route('admin.block', $arif), ['reason' => 'Only trying'])->assertSessionHasNoErrors();
        $this->assertNotNull($arif->fresh()->blocked_at);

        $this->followingRedirects()->post(route('demo', 'caregiver'))->assertOk()->assertSee('Karim Rahman');
    }

    /** With too many rooms the oldest ones go. One address can make 400 in an hour (throttle:demo). */
    public function test_one_address_cannot_push_out_the_rooms_of_all_others(): void
    {
        $this->assertGreaterThan(2 * 400, DemoWorld::ROOMS);
    }

    public function test_a_room_can_be_built_at_any_time_of_the_day(): void
    {
        foreach (['00:00', '00:20', '07:09', '14:00', '23:59'] as $time) {
            $this->clockIs($time);
            $visitor = DemoWorld::account(DemoWorld::build(), 'caregiver');
            $this->assertSame(0, Reading::where('taken_at', '>', now())->count());
            $this->logInAs($visitor)->get(route('today', $visitor->people()->first()))->assertOk();
        }
    }

    public function test_nobody_sees_or_opens_anything_of_another_room_or_of_the_real_site(): void
    {
        [$mine, $other] = [DemoWorld::build(), DemoWorld::build()];
        [$visitor, $doctor, $admin] = array_map(fn ($role) => DemoWorld::account($mine, $role), ['caregiver', 'doctor', 'admin']);
        $father = $visitor->people()->first();
        $otherRoom = [DemoWorld::account($other, 'caregiver')->people()->first(), DemoWorld::account($other, 'doctor')->doctor];
        $realSite = [$this->person, $this->doctor()];

        foreach ([$otherRoom, $realSite] as [$person, $theirDoctor]) {
            $question = $this->checkup($theirDoctor, person: $person);
            $complaint = $theirDoctor->complaints()->create(['user_id' => $person->created_by, 'reason' => 'He asked for money.']);

            $this->logInAs($visitor)->get(route('today', $person))->assertForbidden();
            $this->post(route('checkup.store', [$father, $theirDoctor]), ['question' => 'Can you see me?', 'agree' => 1])->assertNotFound();
            $this->logInAs($doctor)->get(route('desk.show', $question))->assertNotFound();
            $this->logInAs($admin)->get(route('admin.certificate', $theirDoctor))->assertNotFound();
            $this->post(route('admin.decide', $theirDoctor), ['status' => 'suspended', 'admin_note' => 'No'])->assertNotFound();
            $this->post(route('admin.complaint', $complaint), ['status' => 'upheld'])->assertNotFound();
        }

        $page = $this->get(route('admin'));
        $doctors = $this->logInAs($visitor)->get(route('checkups', $father))->viewData('doctors')->pluck('doctor');
        foreach ([$page->viewData('complaints'), $page->viewData('pending'), $doctors] as $rows) {
            $this->assertSame([$mine], $rows->pluck('user.demo_room')->unique()->all());
        }
        $this->logInAs($this->person->owner)->get(route('checkups', $this->person))->assertViewHas('doctors', fn ($real) => $real->count() === 1);
    }

    public function test_a_room_is_deleted_after_a_day_and_everything_else_stays(): void
    {
        Storage::fake('local')->put('certificates/demo.jpg', 'picture');
        $this->clockIs('2026-12-25 11:59');
        $member = $this->member();                           // a real account that is just as old
        Decision::log('blocked', 'Rafi');
        DemoWorld::account(DemoWorld::build(), 'doctor')->doctor->update(['certificate' => 'certificates/demo.jpg']);
        $this->clockIs('2026-12-25 12:01');
        $young = DemoWorld::build();

        $this->clockIs('2026-12-26 12:00');
        $this->artisan('demo:clean')->assertSuccessful();
        $this->assertSame([null, $young], User::orderBy('id')->pluck('demo_room')->unique()->values()->all());
        $this->assertModelExists($member);
        $this->assertSame([null, $young], Decision::orderBy('id')->pluck('demo_room')->unique()->values()->all());
        Storage::disk('local')->assertMissing('certificates/demo.jpg');
    }
}
