<?php

namespace Tests\Feature;

use App\Models\Checkup;
use App\Models\Doctor;
use App\Models\User;
use App\Support\BloodPressure;
use App\Support\BloodSugar;
use App\Support\DemoWorld;
use App\Support\SampleDoctors;
use App\Support\SampleFamily;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Three invented doctors: the app answers for them, says so on every page, and can remove them again. */
class SampleDoctorTest extends TestCase
{
    /** One pressure and one sugar for every group */
    private const PRESSURES = ['low' => [85, 55], 'normal' => [115, 75], 'raised' => [125, 75], 'high1' => [135, 85], 'high2' => [152, 94], 'severe' => [186, 124]];

    private const SUGARS = ['sugar-very-low' => 2.8, 'sugar-low' => 3.6, 'sugar-normal' => 6.2, 'sugar-high' => 9.4, 'sugar-very-high' => 15.0, 'sugar-danger' => 19.5];

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('doctors:sample')->assertSuccessful();
    }

    private function ask(string $kind, string $question, $person = null)
    {
        $person ??= $this->person;
        $this->post(route('checkup.store', [$person, SampleDoctors::of($kind)]), ['question' => $question])
            ->assertRedirect(route('checkups', $person))->assertSessionHas('done', 'The answer is here');

        return $person->checkups()->latest('id')->first();
    }

    public function test_the_server_adds_them_once_and_removes_them_with_all_their_answers(): void
    {
        $this->artisan('doctors:sample')->assertSuccessful();
        $this->assertSame(['Diabetes', 'Heart', 'Medicine'], Doctor::orderBy('specialty')->pluck('specialty')->all());

        $real = $this->checkup($this->doctor());
        $this->pressure(152, 94);
        $this->ask('Heart', 'The pressure is high. What can we do?');
        config(['app.sample_doctors' => false]);
        $this->artisan('doctors:sample')->assertSuccessful();

        $this->assertSame([$real->doctor_id], Doctor::pluck('id')->all());
        $this->assertSame([$real->id], Checkup::pluck('id')->all());
        $this->assertSame(0, User::where('email', 'like', '%.invalid')->count());
        $this->get(route('reading.show', [$this->person, $this->person->readings()->first()]))->assertOk()->assertDontSee('An invented doctor');
    }

    public function test_every_number_gets_the_words_that_fit(): void
    {
        $texts = require resource_path('sample-doctor.php');
        $this->assertSame([...BloodPressure::GROUPS, ...BloodSugar::GROUPS], array_keys($texts));
        $this->assertSame(array_keys(require resource_path('steps.php')), array_keys($texts));

        foreach ([...self::PRESSURES, ...self::SUGARS] as $group => $value) {
            $reading = is_array($value) ? $this->pressure(...$value) : $this->sugar($value);
            $this->assertSame($group, $reading->group());

            foreach (['en' => 'An invented doctor.', 'bn' => 'বানানো ডাক্তার।'] as $language => $sign) {
                app()->setLocale($language);
                $this->withSession(['locale' => $language]);
                $page = $this->get(route('reading.show', [$this->person, $reading]))->assertOk();
                $page->assertSee($texts[$group][$language][0])->assertSee($sign);
            }

            $reading->delete();
        }
    }

    /** "Measure again after 15 minutes" would be wrong when somebody has just done that. */
    public function test_after_the_second_measurement_the_doctor_says_something_else(): void
    {
        foreach (['low', 'high1', 'high2', 'severe'] as $group) {
            $this->pressure(...self::PRESSURES[$group], more: ['taken_at' => now()->subMinutes(16)]);
            $second = $this->pressure(...self::PRESSURES[$group]);
            $texts = (require resource_path('sample-doctor.php'))[$group]['en'];
            $this->get(route('reading.show', [$this->person, $second]))->assertSee($texts[1])->assertDontSee($texts[0]);
            $this->person->readings()->delete();
        }
    }

    public function test_a_question_is_answered_at_once_from_the_last_measurement(): void
    {
        $this->pressure(152, 94, ['taken_at' => now()->subDay()]);
        $answer = $this->ask('Heart', 'He often forgets the tablet. What can we do?');
        $this->assertSame('answered', $answer->status);
        $this->assertStringStartsWith('The last pressure is 152/94 (Yesterday, 12:00 PM): High pressure, stage 2.', $answer->advice);
        $this->assertStringContainsString('see a doctor this week', $answer->advice);
        $this->assertStringEndsWith('your own doctor decides that.', $answer->advice);
        $this->get(route('checkups', $this->person))->assertSee($answer->advice)->assertDontSee('Complain about this doctor');

        // The words of the question decide what it is about, and without a number there is no answer.
        $this->assertStringStartsWith('There is no sugar in the report yet.', $this->ask('Heart', 'How much sugar is too much?')->advice);
        $this->sugar(19.5);
        $this->assertStringContainsString('call 999 now', $this->ask('Diabetes', 'What should we eat today?')->advice);
        $this->assertStringStartsWith('The last pressure is 152/94', $this->ask('Diabetes', 'And what about the pressure?')->advice);
    }

    public function test_a_word_of_danger_comes_before_everything_else(): void
    {
        $this->pressure(115, 75);
        $this->assertSame('This can be an emergency. Do not wait for an answer here, call 999 now.', $this->ask('Medicine', 'He has pain in the chest since noon')->advice);
    }

    /** The invented father can ask an invented doctor, but no real one. */
    public function test_the_example_family_can_ask_them(): void
    {
        SampleFamily::for($this->person->owner);
        $father = $this->person->owner->people()->where('relation', 'Father')->first();
        $question = $father->checkups()->sole();
        $this->assertSame('Dr. Farhana Islam', $question->doctorName());
        $this->assertTrue($question->created_at < $question->seen_at && $question->seen_at < $question->answered_at);
        $this->get(route('checkups', $father))->assertSee(['Dr. Nusrat Jahan', 'Diabetes, Palash Clinic (demo), Sylhet', route('checkup.create', [$father, SampleDoctors::of('Diabetes')])], false);
        $this->get(route('checkup.create', [$father, SampleDoctors::of('Heart')]))->assertOk()->assertSee('no person reads the question');
        $this->assertStringStartsWith('The last pressure is', $this->ask('Heart', 'Is the medicine working well?', $father)->advice);
        $this->post(route('checkup.store', [$father, $this->doctor()]), ['question' => 'Is the medicine working?', 'agree' => 1])->assertForbidden();
    }

    public function test_the_example_can_start_again(): void
    {
        $user = $this->person->owner;
        $this->post(route('sample.store'))->assertRedirect(route('app'));
        $old = $user->people()->where('is_sample', true)->pluck('id');
        $this->post(route('sample.store'));
        $new = $user->people()->where('is_sample', true)->get();

        $this->assertSame(['Father', 'Mother', 'Son'], $new->pluck('relation')->all());
        $this->assertEmpty($old->intersect($new->pluck('id')));
        $this->assertTrue($this->person->fresh()->exists);
        $this->get(route('account'))->assertSee('Start the example again');
    }

    public function test_nobody_gets_into_the_account_of_a_sample_doctor(): void
    {
        config(['mail.default' => 'smtp']);
        Mail::fake();
        $this->asGuest()->post(route('password.email'), ['email' => 'demo-101@sample.invalid']);
        Mail::assertNothingSent();
        $this->post(route('login'), ['email' => 'demo-101@sample.invalid', 'password' => 'sample'])->assertSessionHasErrors('email');
    }

    /** There a visitor plays the doctor and answers. */
    public function test_the_practice_rooms_have_their_own_doctors(): void
    {
        $arif = DemoWorld::account(DemoWorld::build(), 'caregiver');
        $father = $arif->family()->firstWhere('relation', 'Father');
        $this->logInAs($arif)->get(route('reading.show', [$father, $father->readings()->where('type', 'bp')->first()]))->assertOk()->assertDontSee('An invented doctor');
        $this->post(route('checkup.store', [$father, SampleDoctors::of('Heart')]), ['question' => 'Is the medicine working?'])->assertNotFound();
    }
}
