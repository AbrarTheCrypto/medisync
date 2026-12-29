<?php

namespace Tests\Feature;

use App\Models\Complaint;
use App\Models\Decision;
use App\Models\Doctor;
use App\Models\User;
use App\Support\DemoWorld;
use App\Support\SystemCheck;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** A doctor sends a certificate, the admin checks it and decides about complaints and accounts. The admin never sees health data. */
class AdminTest extends TestCase
{
    private const PAGES = ['admin', 'admin.doctors', 'admin.accounts', 'admin.system'];

    private User $farhana;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->farhana = $this->user('doctor', 'Farhana Islam');
    }

    /** The doctor sends the papers. */
    private function send(array $more = [])
    {
        return $this->logInAs($this->farhana)->post(route('desk.papers'), [
            'bmdc_no' => 'A-12345', 'specialty' => 'Heart', 'hospital' => 'Shapla Hospital', 'district' => 'Dhaka',
            'certificate' => UploadedFile::fake()->image('certificate.png', 300, 200), ...$more,
        ]);
    }

    /** The picture on the disk. There is never more than one. */
    private function picture(): string
    {
        $this->assertSame([Doctor::first()->certificate], Storage::disk('local')->allFiles());

        return Storage::disk('local')->get(Doctor::first()->certificate);
    }

    private function admin(): static
    {
        return $this->logInAs($this->user('admin'));
    }

    private function decide(string $status, ?string $note = null)
    {
        return $this->post(route('admin.decide', Doctor::first()), ['status' => $status, 'admin_note' => $note]);
    }

    private function complaint(Doctor $doctor, string $reason = 'He asked for money.'): Complaint
    {
        return $doctor->complaints()->create(['user_id' => $this->member()->id, 'reason' => $reason]);
    }

    private function block(User $user, ?string $reason = 'His phone was stolen.')
    {
        return $this->post(route('admin.block', $user), ['reason' => $reason]);
    }

    /** One column of the list on a page, for example the names of all accounts. */
    private function column(string $page, string $list, string $column, array $filter = []): array
    {
        return $this->get(route($page, $filter))->assertOk()->viewData($list)->pluck($column)->all();
    }

    public function test_the_papers_wait_for_the_admin_who_verifies_the_doctor(): void
    {
        $this->send(['bmdc_no' => 'A-১২৩৪৫', 'status' => 'verified', 'user_id' => 99])->assertRedirect(route('desk'));
        $this->assertDatabaseHas('doctors', ['user_id' => $this->farhana->id, 'bmdc_no' => 'A-12345', 'status' => 'pending', 'admin_note' => null]);
        $this->decide('verified')->assertForbidden();        // not by the doctor

        foreach (['verified', 'suspended', 'verified'] as $status) {
            $this->admin()->decide($status, 'A reason')->assertSessionHasNoErrors();
            $this->assertSame($status, Doctor::first()->status);
        }
    }

    public function test_a_no_needs_a_reason_that_the_doctor_reads(): void
    {
        $this->send();
        $this->admin()->decide('the best', 'A reason')->assertSessionHasErrors('status');
        $this->decide('rejected')->assertSessionHasErrors('admin_note');
        $this->decide('rejected', 'The number does not match.');
        $this->logInAs($this->farhana)->get(route('desk'))->assertSee('The number does not match.');

        $this->admin()->decide('suspended', 'He asked for money.');
        $this->send()->assertForbidden();                    // new papers do not help after that
    }

    /** So nothing that was hidden in it is kept. And no address of the site leads to the file, only the page for the admin (see PagesTest). */
    public function test_the_picture_is_drawn_again_and_stays_private(): void
    {
        $photo = UploadedFile::fake()->image('photo.jpg', 2000, 1000)->getContent().'<?php echo "hidden";';
        $this->send(['certificate' => UploadedFile::fake()->createWithContent('../../evil.php.jpg', $photo)])->assertSessionHasNoErrors();

        $size = getimagesizefromstring($this->picture());
        $this->assertSame([1600, 800, 'image/jpeg'], [$size[0], $size[1], $size['mime']]);
        $this->assertStringNotContainsString('hidden', $this->picture());
        $this->assertMatchesRegularExpression('#^certificates/[A-Za-z0-9]{40}\.jpg$#', $file = Doctor::first()->certificate);
        collect(["/storage/$file", "/$file", "/storage/app/private/$file"])->each(fn ($guess) => $this->get($guess)->assertNotFound());
        $this->admin()->get(route('admin.certificate', Doctor::first()))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    public function test_only_a_real_picture_is_taken(): void
    {
        $text = UploadedFile::fake()->createWithContent('certificate.jpg', 'Only text');
        $drawing = UploadedFile::fake()->createWithContent('certificate.svg', '<svg/>');
        $wide = UploadedFile::fake()->image('certificate.jpg', 5001, 20);           // would need too much memory
        foreach ([$text, $drawing, $wide, UploadedFile::fake()->image('certificate.jpg')->size(5000), null] as $file) {
            $this->send(['certificate' => $file])->assertSessionHasErrors('certificate');
        }

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_corrected_papers_go_back_to_the_admin(): void
    {
        $this->send();
        $this->admin()->decide('verified');
        $first = $this->picture();

        $this->send(['bmdc_no' => 'A-54321', 'certificate' => null])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('doctors', ['bmdc_no' => 'A-54321', 'status' => 'pending']);
        $broken = UploadedFile::fake()->createWithContent('certificate.jpg', substr($first, 0, 300));
        $this->send(['certificate' => $broken])->assertSessionHasErrors('certificate');
        $this->assertSame($first, $this->picture());         // no new picture or a broken one: the old one stays

        $this->send(['certificate' => UploadedFile::fake()->image('new.png', 100, 100)]);
        $this->assertNotSame($first, $this->picture());
        $this->delete(route('account.destroy'), ['confirm_password' => 'secret123']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /** The admin has compared the name with the register. */
    public function test_a_doctor_with_a_new_name_is_checked_again(): void
    {
        $doctor = $this->doctor();
        $this->logInAs($doctor->user)->patch(route('account.update'), ['name' => $doctor->user->name]);
        $this->assertSame('verified', $doctor->refresh()->status);

        $this->patch(route('account.update'), ['name' => 'Somebody Famous']);
        $this->assertSame('pending', $doctor->refresh()->status);
    }

    public function test_the_admin_sees_when_two_accounts_use_the_same_number(): void
    {
        [$first, $second, $hint] = [$this->doctor(), $this->doctor('pending'), 'Another account uses the same BMDC number'];
        $second->update(['bmdc_no' => 'B-1']);
        $this->admin()->get(route('admin'))->assertDontSee($hint);

        $second->update(['bmdc_no' => 'a 12345']);           // the first one has A-12345
        $this->get(route('admin'))->assertSee($hint);
    }

    /** The pages themselves are closed for everybody else too, see PagesTest. */
    public function test_nobody_else_can_decide_anything(): void
    {
        [$complaint, $account] = [$this->complaint($this->doctor()), $this->member()];

        foreach ([$this->person->owner, $this->farhana] as $user) {
            $this->logInAs($user)->decide('suspended', 'No')->assertForbidden();
            $this->post(route('admin.complaint', $complaint), ['status' => 'upheld'])->assertForbidden();
            $this->block($account)->assertForbidden();
            $this->delete(route('admin.unblock', $account))->assertForbidden();
        }
        $this->asGuest()->block($account)->assertRedirect(route('login'));

        $this->app['env'] = 'local';                         // the check of the secret token is switched off while testing
        $this->admin()->block($account)->assertSessionHasErrors('limit');
        $this->delete(route('admin.unblock', $account))->assertSessionHasErrors('limit');
        $this->decide('suspended', 'No')->assertSessionHasErrors('limit');
        $this->assertDatabaseCount('decisions', 0);
    }

    public function test_what_waits_longest_comes_first_and_decided_complaints_move_to_the_log(): void
    {
        [$first, $second] = [$this->doctor('pending'), $this->doctor('pending')];
        [$rude, $money] = [$this->complaint($second, 'He was rude.'), $this->complaint($second)];
        $this->clockIs('2026-12-28 17:00');
        $first->touch();                                     // new papers wait from now on

        $page = $this->admin()->get(route('admin'))->assertSeeInOrder(['Waiting for 2 days', 'He was rude.', 'He asked for money.']);
        $this->assertSame([$second->id, $first->id], $page->viewData('pending')->pluck('id')->all());

        $this->post(route('admin.complaint', $rude), ['status' => 'maybe'])->assertSessionHasErrors('status');
        $this->post(route('admin.complaint', $rude), ['status' => 'dismissed'])->assertSessionHas('done', 'Complaint was not right');
        $page = $this->get(route('admin'))->assertSeeInOrder(['He asked for money.', 'Decided so far', 'Complaint was not right', 'He was rude.']);
        $this->assertSame([$money->id], $page->viewData('complaints')->pluck('id')->all());

        $this->post(route('admin.complaint', $money), ['status' => 'upheld']);
        Doctor::query()->update(['status' => 'verified']);
        $this->get(route('admin'))->assertSee('Nothing is waiting.')->assertDontSee('Papers to check');
    }

    /** With the name and the reason of that moment, so that a line stays readable when the account or the admin is gone. */
    public function test_every_decision_is_written_into_the_log(): void
    {
        [$doctor, $rafi] = [$this->doctor('pending'), $this->member('Rafi')];
        $this->logInAs($admin = $this->user('admin'));
        $this->decide('rejected', 'Not readable.');
        $this->decide('verified');
        $this->decide('suspended', 'Rude.');
        $this->decide('verified')->assertSessionHas('done', 'Doctor brought back');
        collect(['upheld', 'dismissed'])->each(fn ($status) => $this->post(route('admin.complaint', $this->complaint($doctor)), ['status' => $status]));
        $this->block($rafi)->assertSessionHas('done', 'Account blocked');
        $this->delete(route('admin.unblock', $rafi))->assertSessionHas('done', 'Account opened again');

        $name = $doctor->user->name;
        $this->assertSame([
            ['rejected', $name, 'Not readable.'], ['verified', $name, null], ['suspended', $name, 'Rude.'], ['returned', $name, null],
            ['upheld', $name, 'He asked for money.'], ['dismissed', $name, 'He asked for money.'],
            ['blocked', 'Rafi', 'His phone was stolen.'], ['unblocked', 'Rafi', null],
        ], Decision::orderBy('id')->get()->map(fn ($line) => array_values($line->only('action', 'about', 'note')))->all());

        $rafi->delete();
        $admin->delete();
        $page = $this->admin()->get(route('admin'))->assertSeeInOrder(['Account opened again', 'Rafi', 'someone', 'Account blocked', 'Rafi', 'His phone was stolen.']);
        $this->assertCount(8, $page->viewData('decisions'));
    }

    public function test_the_table_of_doctors_shows_what_is_behind_the_score(): void
    {
        $doctor = $this->doctor();
        collect([2, 4.2, 100])->each(fn ($hours) => $this->checkup($doctor, ['answered_at' => now()->addMinutes($hours * 60)]));
        $this->checkup($doctor);                             // waits for an answer
        $this->complaint($doctor)->forceFill(['status' => 'upheld'])->save();
        $this->complaint($doctor);

        $row = $this->admin()->get(route('admin.doctors'))->assertSee('in 5 hours')->viewData('rows')->first();
        $this->assertEquals([75, (object) ['asked' => 4, 'answered' => 3, 'hours' => 4.2, 'upheld' => 1]], [$row->score, $row->facts]);
    }

    public function test_doctors_can_be_filtered_and_found_by_name_or_number(): void
    {
        foreach (['Dr. Farhana' => ['A-12345', 'verified'], 'Karim' => ['B 777', 'pending'], 'Nusrat' => ['C-777', 'rejected'], 'রোকেয়া' => ['D-1', 'suspended']] as $name => [$number, $status]) {
            $doctor = $this->doctor($status);
            $doctor->update(['bmdc_no' => $number]);
            $doctor->user->update(['name' => $name]);
        }
        $this->admin();
        $find = fn (array $filter) => $this->column('admin.doctors', 'rows', 'doctor.user.name', $filter);

        $this->assertSame(['Dr. Farhana', 'Karim', 'Nusrat', 'রোকেয়া'], $find([]));
        $this->assertSame($find([]), $find(['status' => 'nonsense']));
        foreach (['verified' => 'Dr. Farhana', 'pending' => 'Karim', 'rejected' => 'Nusrat', 'suspended' => 'রোকেয়া'] as $status => $name) {
            $this->assertSame([$name], $find(['status' => $status]));
        }
        foreach (['karim' => ['Karim'], 'b777' => ['Karim'], 'B-৭৭৭' => ['Karim'], '777' => ['Karim', 'Nusrat'], 'রোকেয়া' => ['রোকেয়া'], 'nobody' => []] as $search => $names) {
            $this->assertSame($names, $find(['search' => (string) $search]), $search);
        }
        $this->assertSame(['Nusrat'], $find(['search' => '777', 'status' => 'rejected']));
        $this->get(route('admin.doctors', ['search' => 'nobody']))->assertSee('Nobody found.');
    }

    public function test_the_list_of_accounts_shows_a_part_of_the_email_and_only_the_number_of_profiles(): void
    {
        [$arif, $rafi] = [$this->person->owner, $this->member('Rafi')];
        $rafi->update(['email' => 'rafi.ahmed@example.com']);
        $this->profileMadeBy($arif);                         // Abba has no account yet
        $this->profileMadeBy($arif, ['is_sample' => true]);
        $this->profileMadeBy($arif, ['owner_id' => $rafi->id]);

        $page = $this->admin()->get(route('admin.accounts'))->assertSee('r***@example.com')->assertDontSee('rafi.ahmed')->assertDontSee('Abba');
        $this->assertEquals(['Arif' => 2, 'Rafi' => 1, 'Farhana Islam' => 0], $page->viewData('accounts')->pluck('profiles', 'name')->all());
    }

    /** A part of an email finds nobody. Otherwise the hidden rest could be guessed letter by letter. */
    public function test_an_account_is_found_by_its_name_or_its_whole_email(): void
    {
        $this->member('Rafi Ahmed')->update(['email' => 'rafi@example.com']);
        $this->admin();
        $find = fn (string $search) => $this->column('admin.accounts', 'accounts', 'name', ['search' => $search]);

        collect(['ahmed', 'Rafi@Example.com'])->each(fn ($search) => $this->assertSame(['Rafi Ahmed'], $find($search)));
        collect(['rafi@', '@example.com', 'afi@example.com', 'nobody'])->each(fn ($search) => $this->assertSame([], $find($search)));
    }

    public function test_one_page_has_thirty_accounts_and_the_search_goes_along(): void
    {
        collect(range(1, 31))->each(fn () => $this->member('Rafi'));
        $first = $this->admin()->get(route('admin.accounts', ['search' => 'rafi']))->assertSee('Older')->assertDontSee('Newer')->viewData('accounts');
        $second = $this->get($first->nextPageUrl())->assertSee('Newer')->assertDontSee('Older')->viewData('accounts');

        $this->assertSame([30, 1], [$first->count(), $second->count()]);
        $this->assertEmpty($first->pluck('id')->intersect($second->pluck('id')));
    }

    public function test_a_blocked_account_is_out_with_the_next_click_until_it_is_opened_again(): void
    {
        $arif = $this->person->owner;
        $login = fn (string $password) => $this->asGuest()->post(route('login'), ['email' => $arif->email, 'password' => $password]);
        $login('secret123')->assertRedirect(route('app'));

        $this->admin()->block($arif, null)->assertSessionHasErrors('reason');
        $this->block($arif)->assertSessionHasNoErrors();
        $this->get(route('admin.accounts'))->assertSee('Open again');

        $this->logInAs($arif)->get(route('today', $this->person))->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get(route('login'))->assertSee('This account is blocked.');
        $this->logInAs($arif)->getJson(route('reminders.due'))->assertUnauthorized();              // then the phone forgets its reminders (public/sw.js)
        $this->logInAs($arif)->get(route('first-aid.show', 'stroke'))->assertOk();                  // open to everyone, also to him

        $words = fn (string $password) => $this->followingRedirects()->from(route('login'))->asGuest()->post(route('login'), ['email' => $arif->email, 'password' => $password]);
        $words('secret123')->assertSee('This account is blocked.')->assertDontSee('is not right');
        $this->assertGuest();
        $words('wrong1234')->assertSee('is not right')->assertDontSee('This account is blocked.');  // so nobody learns which accounts exist
        $cookies = array_map(fn ($cookie) => $cookie->getName(), $login('secret123')->headers->getCookies());
        $this->assertSame([], preg_grep('/^remember_/', $cookies));

        $this->admin()->delete(route('admin.unblock', $arif));
        $this->asGuest()->post(route('login'), ['email' => $arif->email, 'password' => 'secret123'])->assertRedirect(route('app'));
    }

    public function test_an_admin_can_not_block_himself_or_another_admin(): void
    {
        [$me, $other] = [$this->user('admin', 'Me'), $this->user('admin', 'Other')];
        $this->logInAs($me);
        collect([$me, $other])->each(fn ($admin) => $this->block($admin)->assertNotFound());

        $this->assertSame([null, null], [$me->fresh()->blocked_at, $other->fresh()->blocked_at]);
        $this->assertEqualsCanonicalizing(['Arif', 'Farhana Islam'], $this->column('admin.accounts', 'accounts', 'name'));
    }

    public function test_the_day_of_the_last_visit_is_written_once_a_day(): void
    {
        $writes = 0;
        User::updated(function () use (&$writes) {
            $writes++;
        });
        $visit = fn () => $this->logInAs($this->person->owner)->get(route('account'))->assertOk();

        $visit();
        $visit();
        $this->assertSame([1, '2026-12-26'], [$writes, $this->person->owner->fresh()->seen_on->toDateString()]);
        $this->clockIs('2026-12-27 00:01');
        $visit();
        $this->assertSame([2, '2026-12-27'], [$writes, $this->person->owner->fresh()->seen_on->toDateString()]);
    }

    public function test_the_system_page_counts_without_examples_and_practice_rooms(): void
    {
        DemoWorld::build();
        $this->pressure(person: $this->profileMadeBy($this->person->owner, ['is_sample' => true]));
        $this->pressure();
        $this->sugar(6.1);
        $this->taken($this->medicine());
        $this->pressure()->forceFill(['created_at' => '2026-12-25 23:59'])->save();
        $this->pressure()->forceFill(['created_at' => '2026-12-13 00:01'])->save();
        $this->pressure()->forceFill(['created_at' => '2026-12-12 23:59'])->save();         // one day too old
        $this->person->owner->devices()->create(['address' => 'https://fcm.googleapis.com/phone', 'address_hash' => 'x']);
        $this->person->owner->forceFill(['seen_on' => '2026-12-20'])->save();
        $this->doctor()->user->forceFill(['seen_on' => '2026-12-19'])->save();              // one day too old

        $page = $this->admin()->get(route('admin.system'))->assertSee('PHP '.PHP_VERSION);
        $this->assertSame([
            'Family accounts' => 1, 'Profiles' => 1, 'Verified doctors' => 1, 'Active in the last 7 days' => 1, 'Phones with reminders' => 1, 'Entries today' => 3,
            'Tried it without an account, 7 days' => 0, 'Opened an account after that, 7 days' => 0, 'Opened an account at once, 7 days' => 0,
        ], $page->viewData('numbers'));
        $this->assertSame([3, 1, ...array_fill(0, 11, 0), 1], $page->viewData('days')->pluck('entries')->all());
    }

    /** First everything is wrong, then everything is right. A check must not break the page that shows it. */
    public function test_the_checks_see_what_is_wrong_and_say_what_to_do(): void
    {
        $admin = $this->user('admin');
        $this->assertNull(collect(SystemCheck::for($admin))->firstWhere('name', 'Address')->ok);    // nobody judges a computer for development
        $this->app['env'] = 'production';
        $names = ['Database', 'Files', 'Reminders', 'Email', 'Address'];
        [$sqlite, $folder] = [config('database.default'), config('filesystems.disks.local.root')];

        config(['database.default' => 'nowhere', 'filesystems.disks.local.root' => __FILE__.'/nowhere', 'mail.default' => 'log', 'app.debug' => true]);
        Storage::forgetDisk('local');
        Cache::put('reminders:last', now()->subMinutes(6));
        $checks = collect(SystemCheck::for($admin))->whereIn('name', $names);
        $this->assertSame(array_fill_keys($names, false), $checks->pluck('ok', 'name')->all());
        $this->assertNotContains(null, $checks->pluck('fix')->all());

        config(['database.default' => $sqlite, 'filesystems.disks.local.root' => $folder, 'mail.default' => 'smtp', 'app.debug' => false, 'app.url' => 'https://health.example.org']);
        Storage::forgetDisk('local');
        $this->logInAs($admin)->get(route('admin'))->assertSee('Not right at the moment: Reminders');
        Cache::put('reminders:last', now()->subMinutes(4));
        $checks = collect(SystemCheck::for($admin));
        $this->assertSame(array_fill_keys($names, true), $checks->whereIn('name', $names)->pluck('ok', 'name')->all());
        $this->assertSame([null], $checks->pluck('fix')->unique()->values()->all());
        $this->get(route('admin'))->assertSee('Everything on the site runs');
        $this->get(route('admin.system'))->assertDontSee('What to do');
    }

    /** Two rooms and the real site: three admins, and no two of them see the same thing. */
    public function test_a_practice_room_and_the_real_site_never_see_each_other(): void
    {
        $this->pressure();
        $this->complaint($this->doctor('pending'));
        [$real, $rooms] = [$this->user('admin'), [DemoWorld::build(), DemoWorld::build()]];
        $this->logInAs($real)->block($this->member('Rafi'));
        $admins = [$real, ...array_map(fn ($room) => DemoWorld::account($room, 'admin'), $rooms)];

        $lists = [
            ['admin', 'pending', 'id'], ['admin', 'complaints', 'id'], ['admin', 'decisions', 'id'],
            ['admin.doctors', 'rows', 'doctor.id'], ['admin.accounts', 'accounts', 'id'],
        ];
        foreach ($lists as [$page, $list, $column]) {
            $seen = array_map(fn ($admin) => $this->logInAs($admin)->column($page, $list, $column), $admins);
            $this->assertNotContains([], $seen, "$list is empty");
            $this->assertSame(array_merge(...$seen), array_unique(array_merge(...$seen)), $list);
        }

        $numbers = array_map(fn ($admin) => $this->logInAs($admin)->get(route('admin.system'))->viewData('numbers'), $admins);
        $this->assertSame([3, 1, 1], [$numbers[0]['Family accounts'], $numbers[0]['Profiles'], $numbers[0]['Entries today']]);
        $this->assertSame([9, 7, 3], [$numbers[1]['Family accounts'], $numbers[1]['Profiles'], $numbers[1]['Verified doctors']]);

        foreach ([[$admins[1], $this->person->owner], [$admins[1], DemoWorld::account($rooms[1], 'parent')], [$real, DemoWorld::account($rooms[0], 'parent')]] as [$admin, $stranger]) {
            $this->logInAs($admin)->block($stranger)->assertNotFound();
            $this->delete(route('admin.unblock', $stranger))->assertNotFound();
        }
    }

    /** Everybody can be the admin of a practice room, also somebody who looks for a way into the real site. */
    public function test_a_practice_room_tells_a_stranger_nothing_about_the_real_site(): void
    {
        $real = $this->member('Rafi');
        $this->logInAs(DemoWorld::account(DemoWorld::build(), 'admin'));

        $this->get(route('admin.accounts'))->assertSee('Rokeya Begum')->assertDontSee('@');
        foreach (['Rafi', $real->email] as $search) {
            $this->assertSame([], $this->column('admin.accounts', 'accounts', 'name', ['search' => $search]));
        }
        $this->block($real, null)->assertNotFound();         // the same answer as for a number that does not exist
        $this->post(route('admin.block', 99999))->assertNotFound();

        $this->app['env'] = 'production';                    // and something is wrong there
        config(['app.debug' => true]);
        $this->get(route('admin'))->assertDontSee('Address');
        $page = $this->get(route('admin.system'))->assertSee('Only the real admin sees these');
        collect([PHP_VERSION, app()->version(), 'Debug', ' GB', base_path(), 'SQLite', 'MariaDB'])->each(fn ($secret) => $page->assertDontSee($secret));
    }

    /** Not in a word on the pages, and not even asked from the database: readings and doses are counted, nothing else is touched. */
    public function test_no_page_of_the_admin_shows_or_reads_health_data(): void
    {
        $this->person->update(['name' => 'Karim Rahman', 'conditions' => 'Diabetes type 2', 'allergies' => 'Penicillin']);
        $this->pressure(151, 94, ['note' => 'Dizzy']);
        $this->taken($this->medicine());
        $this->person->contacts()->create(['name' => 'Tanvir', 'phone' => '01712345678']);
        $this->checkup($doctor = $this->doctor(), ['question' => 'Is the sugar too high?', 'advice' => 'Eat less rice.', 'answered_at' => now()]);
        $this->complaint($doctor);
        $questions = [];
        DB::listen(function ($query) use (&$questions) {
            $questions[] = $query->sql;
        });

        foreach (self::PAGES as $page) {
            $text = strip_tags($this->admin()->get(route($page))->assertOk()->getContent());
            foreach (['Karim Rahman', 'Diabetes type 2', 'Penicillin', '151', 'Dizzy', 'Metformin', '01712345678', 'Is the sugar too high?', 'Eat less rice.'] as $secret) {
                $this->assertStringNotContainsString($secret, $text, $page);
            }
        }
        $health = preg_grep('/["`](readings|doses|medicines|contacts|activities)["`]/', $questions);
        $this->assertCount(2, $health);
        $this->assertCount(2, preg_grep('/^select date\(created_at\) as day, count\(\*\) as entries from/', $health));
        $this->assertSame([], preg_grep('/question|advice|conditions|allergies|select \* from ["`]people/', $questions));
    }

    /** Nobody can register as an admin on the site. */
    public function test_an_admin_is_made_in_the_terminal(): void
    {
        $make = fn (string $email, string $password) => $this->artisan('admin:create', ['email' => $email])
            ->expectsQuestion('Name', 'Site admin')->expectsQuestion('Password (12 or more, letters and numbers)', $password);

        $make('admin@example.com', 'short')->assertFailed()->run();
        $make('admin@example.com', 'secret12345')->assertFailed()->run();
        $make($this->farhana->email, 'secret123456')->assertFailed()->run();
        $make('Admin@Example.com', 'secret123456')->assertSuccessful()->run();
        $this->asGuest()->post(route('login'), ['email' => 'admin@example.com', 'password' => 'secret123456'])->assertRedirect(route('admin'));
    }
}
