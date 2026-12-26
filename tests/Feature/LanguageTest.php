<?php

namespace Tests\Feature;

use App\Http\Controllers\PersonController;
use App\Models\Doctor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Bangla is the first language, English the second. Both must be complete. */
class LanguageTest extends TestCase
{
    private function texts(string $language): array
    {
        return json_decode(File::get(lang_path("$language.json")), true);
    }

    public function test_the_first_language_is_bangla_and_the_button_changes_it(): void
    {
        app()->setLocale((require config_path('app.php'))['locale']);                // undo the English of the tests
        $this->asGuest()->get(route('login'))->assertSee('<html lang="bn"', false);

        $this->post(route('language', 'en'))->assertRedirect()->assertPlainCookie('language', 'en');
        $this->withUnencryptedCookie('language', 'en')->get(route('login'))->assertSee('<html lang="en"', false);
        $this->withUnencryptedCookie('language', 'nonsense')->get(route('login'))->assertOk()->assertDontSee('nonsense');
        $this->post('/language/fr')->assertNotFound();
    }

    /** Looks for every __('text') in the pages and in the code. */
    public function test_every_text_has_a_bangla_version(): void
    {
        $files = [...File::allFiles(resource_path('views')), ...File::allFiles(app_path())];
        preg_match_all("/__\('((?:[^'\\\\]|\\\\.)+)'\s*[,)]/", implode("\n", array_map(fn ($file) => $file->getContents(), $files)), $found);
        $texts = [...array_map(stripslashes(...), $found[1]), ...PersonController::RELATIONS, ...Doctor::SPECIALTIES];

        $this->assertGreaterThan(500, count($texts));
        $this->assertSame([], array_values(array_unique(array_diff($texts, array_keys($this->texts('bn'))))));
    }

    /** ":name stopped" needs :name in every language. A short key like food.after has a text in both files. */
    public function test_no_text_is_empty_and_the_places_for_names_are_the_same(): void
    {
        [$bangla, $english] = [$this->texts('bn'), $this->texts('en')];
        $places = fn (string $text) => preg_match_all('/:[a-z]+/', $text, $found) ? collect($found[0])->unique()->sort()->values()->all() : [];

        foreach ($bangla as $key => $text) {
            $this->assertSame($places($english[$key] ?? $key), $places($text), $key);
            $this->assertNotSame('', trim($text), $key);
        }
        $this->assertSame([], array_diff_key($english, $bangla));
        $this->assertSame([], array_diff(preg_grep('/^[a-z0-9]+(\.[a-z0-9]+)+$/', array_keys($bangla)), array_keys($english)));
    }

    public function test_every_mistake_in_a_form_is_explained_in_bangla(): void
    {
        [$person, $checkup, $long] = [$this->person, $this->checkup($this->doctor()), str_repeat('a', 2001)];
        $bp = ['type' => 'bp', 'systolic' => 80, 'diastolic' => 120, 'pulse' => 999, 'context' => 'x', 'taken_at' => '2030-01-01'];

        $forms = [
            [null, 'post', route('register'), ['name' => $long, 'email' => $person->owner->email, 'password' => 'abc', 'role' => 'admin']],
            [null, 'post', route('password.update'), ['token' => 'x', 'email' => 'x', 'password' => '12345678']],
            [$person->owner, 'put', route('account.password'), ['current_password' => 'wrong', 'password' => 'onlyletters']],
            [$person->owner, 'post', route('person.store'), ['relation' => 'x', 'birth_year' => 1700, 'sex' => 'x', 'blood_group' => 'x', 'allergies' => $long]],
            [$person->owner, 'put', route('person.update', $person), ['target_systolic' => 90, 'target_diastolic' => 95]],
            [$person->owner, 'delete', route('person.destroy', $person), ['name_again' => 'wrong']],
            [$person->owner, 'post', route('reading.store', $person), $bp],
            [$person->owner, 'post', route('reading.store', $person), ['type' => 'sugar', 'value' => 'sweet', 'note' => $long, 'taken_at' => 'soon']],
            [$person->owner, 'post', route('medicine.store', $person), ['every' => 7, 'first' => '2020-01-01']],
            [$person->owner, 'post', route('medicine.store', $person), ['every' => 1, 'morning' => 99, 'noon' => 'x', 'stock' => -1, 'days' => 999]],
            [$person->owner, 'put', route('alarms.update', $person), ['morning_time' => '13:00', 'noon_time' => 'x', 'evening_time' => '23:00']],
            [$person->owner, 'post', route('contact.store', $person), ['phone' => 'x']],
            [$person->owner, 'post', route('checkup.store', [$person, $checkup->doctor]), ['question' => 'Hm']],
            [$checkup->doctor->user, 'post', route('desk.papers'), ['bmdc_no' => 'a/b', 'certificate' => UploadedFile::fake()->create('film.mp4', 9000)]],
            [$checkup->doctor->user, 'post', route('desk.answer', $checkup), ['advice' => 'Ok', 'next_visit' => '2020-01-01']],
            [$this->user('admin'), 'post', route('admin.decide', $checkup->doctor), ['status' => 'rejected']],
            [$this->user('admin'), 'post', route('admin.block', $person->owner), []],
        ];

        foreach ($forms as [$user, $method, $address, $mistakes]) {
            $user ? $this->logInAs($user) : $this->asGuest();
            app()->setLocale('bn');
            $this->call($method, $address, $mistakes)->assertRedirect();
            $messages = Arr::flatten($this->app['session.store']->get('errors')['default']['messages'] ?? []);

            $this->assertNotEmpty($messages, "$method $address");
            $this->assertSame([], preg_grep('/[a-z]{3}/', $messages));           // no English word, also not as the name of a field
        }
    }
}
