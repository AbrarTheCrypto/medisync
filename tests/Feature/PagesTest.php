<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\DemoWorld;
use DOMDocument;
use DOMXPath;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** Opens every page as a guest, a family member, a doctor and an admin, follows every link and presses every button. */
class PagesTest extends TestCase
{
    /** Who may open which page. "guest" pages are only for people who are not logged in. */
    private const PAGES = [
        'everyone' => 'home rules check first-aid first-aid.show blood offline manifest card',
        'guest' => 'login register password.request password.reset',
        'member' => 'account person.create invite dose.read reminders.due today records records.export reading.show medicines stock prescription alarms alarms.calendar checkups '
            .'family emergency report person.edit reading.create reading.edit medicine.create medicine.edit checkup.create',
        'doctor' => 'account desk desk.show',
        'admin' => 'account admin admin.doctors admin.accounts admin.system admin.certificate',
    ];

    private array $users;

    private array $things;

    /** Links and buttons that were tried already. "Log out" stands on every page. */
    private array $tried = [];

    /** A practice room has some of everything. Its people become real accounts here, and the member owns the profile, so he sees every button. */
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware(ThrottleRequests::class);   // this test is faster than any person, the limits are in SafetyTest
        $room = DemoWorld::build();
        $account = fn (string $role) => DemoWorld::account($room, $role);
        $this->users = ['member' => $account('caregiver'), 'doctor' => $account('doctor'), 'admin' => $account('admin')];
        [$father, $doctor] = [$this->users['member']->people()->first(), $this->users['doctor']->doctor];
        $father->forceFill(['owner_id' => $this->users['member']->id])->save();
        $account('doctor2')->doctor->forceFill(['status' => 'suspended'])->save();
        $account('doctor3')->doctor->forceFill(['status' => 'pending'])->save();
        $account('patient4')->forceFill(['blocked_at' => now()])->save();
        User::query()->update(['demo_room' => null]);
        $father->readings()->where('type', 'bp')->where('taken_at', '<', today()->subDays(3))->delete();         // a few are enough, each has its own buttons

        // One more where the room has only one. A slow query loop shows up only with two rows.
        $doctor->complaints()->create(['user_id' => $father->owner_id, 'reason' => 'He was rude.']);
        collect(['sent', 'sent', 'closed'])->each(fn ($status) => $this->checkup($doctor, ['status' => $status], $father));
        collect(['Napa', 'Ace'])->each(fn ($name) => $this->medicine(['name' => $name, 'ends_at' => '2026-12-20'], $father));
        collect(['one', 'two'])->each(fn ($token) => $father->invites()->create([
            'created_by' => $father->owner_id, 'kind' => 'helper', 'token_hash' => hash('sha256', $token), 'expires_at' => now()->addDay(),
        ]));

        $this->things = [
            'person' => $father, 'token' => 'one', 'code' => $father->card_code, 'topic' => 'stroke', 'doctor' => $doctor,
            'reading' => $this->pressure(190, 125, person: $father), 'medicine' => $father->medicines()->first(), 'checkup' => $doctor->checkups()->first(),
        ];
    }

    private function pagesOf(string ...$roles): array
    {
        return explode(' ', implode(' ', Arr::only(self::PAGES, $roles)));
    }

    private function visitor(string $role): static
    {
        return $role === 'guest' ? $this->asGuest() : $this->logInAs($this->users[$role]);
    }

    private function open(string $page, string $role, array $more = [])
    {
        $more += ['check' => ['systolic' => 128, 'diastolic' => 82], 'dose.read' => ['text' => '1+0+1']][$page] ?? [];
        $parts = Arr::only($this->things, Route::getRoutes()->getByName($page)->parameterNames());

        // What the page before can leave behind: a message, with "Undo" for a member, and a new link for the family page.
        $undo = $role === 'member' ? route('medicine.destroy', [$this->things['person'], $this->things['medicine']]) : null;
        $this->visitor($role)->withSession(['done' => 'Saved', 'undo' => $undo, 'link' => route('invite', 'one')]);

        return $this->get(route($page, [...$parts, ...$more]));
    }

    public static function roles(): array
    {
        return ['a guest' => ['guest'], 'a family member' => ['member'], 'a doctor' => ['doctor'], 'an admin' => ['admin']];
    }

    #[DataProvider('roles')]
    public function test_every_role_can_open_its_own_pages_in_both_languages(string $role): void
    {
        $missing = [];
        Lang::handleMissingKeysUsing(function (string $text, array $places, string $language) use (&$missing) {
            $language === 'bn' && $missing[] = $text;
        });

        foreach ($this->pagesOf('everyone', $role) as $page) {
            foreach (['bn', 'en'] as $language) {
                app()->setLocale($language);
                $answer = $this->open($page, $role);
                $this->assertSame(200, $answer->getStatusCode(), "$page for $role in $language");
            }

            str_contains($answer->headers->get('Content-Type'), 'text/html') && $this->tryEverything($page, $role, $answer->getContent());
        }

        $this->assertSame([], $missing);                     // texts without a Bangla version
    }

    /** The helper may only see. An example cannot be shared, and no doctor can be asked about it. */
    public function test_a_helper_and_an_example_have_no_link_and_no_button_that_is_refused(): void
    {
        $this->users['helper'] = User::firstWhere('email', 'like', 'brother.%');

        foreach (['helper' => false, 'member' => true] as $role => $example) {
            $this->things['person']->forceFill(['is_sample' => $example])->save();
            foreach (explode(' ', 'today records reading.show medicines alarms checkups family emergency report') as $page) {
                $this->tryEverything($page, $role, $this->open($page, $role)->assertOk()->getContent());
            }
        }
    }

    /** The easy screen has the address of the Today page. */
    public function test_the_easy_screen_is_complete_in_both_languages(): void
    {
        $missing = [];
        Lang::handleMissingKeysUsing(function (string $text, array $places, string $language) use (&$missing) {
            $language === 'bn' && $missing[] = $text;
        });
        User::query()->update(['easy' => true]);
        $this->users['helper'] = User::firstWhere('email', 'like', 'brother.%');

        foreach (['member', 'helper'] as $role) {
            foreach (['bn', 'en'] as $language) {
                app()->setLocale($language);
                $page = $this->open('today', $role)->assertOk()->assertViewIs('people.easy');
            }
            $this->tryEverything('the easy screen', $role, $page->getContent());
        }
        $this->assertSame([], $missing);
    }

    /** Guests go to the log in page, all others to their own first page. */
    #[DataProvider('roles')]
    public function test_nobody_can_open_the_pages_of_another_role(string $role): void
    {
        $first = route(['guest' => 'login', 'member' => 'app', 'doctor' => 'desk', 'admin' => 'admin'][$role]);

        foreach (array_diff($this->pagesOf('guest', 'member', 'doctor', 'admin'), $this->pagesOf($role)) as $page) {
            $this->assertSame($first, $this->open($page, $role)->headers->get('Location'), "$role should not see $page");
        }
    }

    /** A new page has to be written into the list above. These four only send people on to another page. */
    public function test_no_page_was_forgotten(): void
    {
        $pages = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => in_array('GET', $route->methods()) && str_starts_with($route->getActionName(), 'App\\'))->map->getName();

        // These have tests of their own: ContactTest, SecondKeyTest, SignUpTest, GoogleTest and AddressTest
        $this->assertSame(['contact', 'key', 'register.code', 'google', 'google.back', 'address', 'address.code', 'app', 'key.new'], $pages->diff($this->pagesOf(...array_keys(self::PAGES)))->values()->all());
    }

    public function test_every_kind_of_record_can_be_shown_and_written(): void
    {
        foreach (['bp', 'sugar', 'weight', 'symptom', 'something-else'] as $type) {
            $this->tryEverything("the form for $type", 'member', $this->open('reading.create', 'member', ['type' => $type])->assertOk()->getContent());
            collect([7, 30, 90, 'x'])->each(fn ($days) => $this->open('records', 'member', ['type' => $type, 'days' => $days])->assertOk());
        }
    }

    public function test_the_pages_of_an_empty_profile_and_of_a_new_doctor_open(): void
    {
        [$this->users['member'], $this->things['person'], $this->things['medicine']] = [$this->person->owner, $this->person, 0];
        foreach (explode(' ', 'today records records.export medicines alarms alarms.calendar checkups family emergency report person.edit') as $page) {
            $this->open($page, 'member')->assertOk();
        }

        foreach ([$this->user('doctor'), $this->doctor('pending')->user, $this->doctor('rejected')->user, $this->doctor('suspended')->user] as $doctor) {
            $this->users['doctor'] = $doctor;
            $this->tryEverything('the desk', 'doctor', $this->open('desk', 'doctor')->assertOk()->getContent());
        }
    }

    /** The icon of the app on a phone starts here. It has short ways to a new reading, to the medicines and to the emergency page. */
    public function test_the_app_opens_the_profile_that_was_used_last(): void
    {
        [$first, $second] = $this->users['member']->people()->get();
        $this->logInAs($this->users['member'])->get('/app')->assertRedirect(route('today', $first));
        $this->get(route('today', $second));
        foreach (['/app' => 'today', '/app/log' => 'reading.create', '/app/medicines' => 'medicines', '/app/emergency' => 'emergency'] as $address => $page) {
            $this->get($address)->assertRedirect(route($page, $second));
        }

        $this->logInAs(User::firstWhere('email', 'like', 'brother.%'))->get('/app/log')->assertRedirect(route('today', $first));      // he may only see
        $this->logInAs($this->member())->get('/app')->assertRedirect(route('person.create'));
    }

    /** One missing file would stop the whole service worker (public/sw.js). */
    public function test_all_files_of_the_app_on_the_home_screen_exist(): void
    {
        preg_match("/const FILES = \[(.*?)\]/s", file_get_contents(public_path('sw.js')), $list);
        preg_match_all("/'(.+?)'/", $list[1], $files);
        $app = $this->get('/manifest.webmanifest')->assertHeader('Content-Type', 'application/manifest+json')->json();
        $this->assertSame(config('app.name'), $app['name']);

        foreach ([...$files[1], $app['start_url'], ...array_column($app['icons'], 'src'), ...array_column($app['shortcuts'], 'url')] as $address) {
            $this->assertTrue(is_file(public_path(parse_url($address, PHP_URL_PATH))) || $this->get($address)->getStatusCode() < 400, "$address is missing");
        }
    }

    /** Follows every link and sends every form once, without typing anything. The server may only ask for something that can be typed there. */
    private function tryEverything(string $page, string $role, string $html): void
    {
        preg_match_all('/icons\.svg#([a-z0-9-]+)/', $html, $used);
        preg_match_all('/ id="([a-z0-9-]+)"/', file_get_contents(public_path('icons.svg')), $drawn);
        $this->assertSame([], array_values(array_diff(array_unique($used[1]), $drawn[1])), "icons on $page are missing");

        $document = new DOMDocument;
        @$document->loadHTML($html);
        $search = new DOMXPath($document);

        foreach ($search->query('//a[starts-with(@href, "'.url('/').'")]/@href') as $link) {
            if ($this->isNew($role.$link->value)) {
                $this->assertContains($this->visitor($role)->get($link->value)->getStatusCode(), [200, 302], "$link->value on $page for $role");
            }
        }

        foreach ($search->query('//form[@method="post" and .//button[not(@disabled)]]') as $form) {
            $values = $boxes = [];
            foreach ($search->query('.//*[@name]', $form) as $field) {
                if ($field->getAttribute('type') === 'hidden') {
                    $values[$field->getAttribute('name')] = $field->getAttribute('value');
                } else {
                    $boxes[] = $field->getAttribute('name');
                }
            }
            $this->assertArrayHasKey('_token', $values, "a form on $page has no secret token");

            $address = $form->getAttribute('action');
            $button = $address.' '.implode(' ', Arr::except($values, '_token'));
            if ($this->isNew($role.$button)) {
                DB::beginTransaction();
                $this->assertSame(302, $this->visitor($role)->post($address, $values)->getStatusCode(), "$button on $page for $role");
                $asked = array_keys(session('errors')['default']['messages'] ?? []);
                DB::rollBack();                              // as if nothing was pressed
                $this->assertSame([], array_values(array_diff($asked, $boxes)), "$button on $page");
            }
        }
    }

    private function isNew(string $linkOrButton): bool
    {
        $new = ! in_array($linkOrButton, $this->tried);
        $this->tried[] = $linkOrButton;

        return $new;
    }
}
