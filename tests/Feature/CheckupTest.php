<?php

namespace Tests\Feature;

use App\Models\Checkup;
use App\Models\Complaint;
use App\Models\Doctor;
use App\Support\DoctorScore;
use Tests\TestCase;

/** The family asks, the doctor reads the report and answers. The open score of the doctor follows. */
class CheckupTest extends TestCase
{
    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctor = $this->doctor();
    }

    private function family(): static
    {
        return $this->logInAs($this->person->owner);
    }

    private function ask(array $more = [], ?Doctor $doctor = null)
    {
        $question = ['question' => 'The pressure is high. What can we do?', 'agree' => 1, ...$more];

        return $this->family()->post(route('checkup.store', [$this->person, $doctor ?? $this->doctor]), $question);
    }

    private function answer(Checkup $checkup, array $more = [])
    {
        return $this->logInAs($this->doctor->user)->post(route('desk.answer', $checkup), ['advice' => 'Please eat less salt.', ...$more]);
    }

    private function score(): ?int
    {
        return DoctorScore::for($this->doctor->fresh());
    }

    /** The doctor gets "not found" on the page and for an answer. */
    private function assertClosedFor(Doctor $doctor, Checkup $checkup): void
    {
        $this->logInAs($doctor->user)->get(route('desk.show', $checkup))->assertNotFound();
        $this->post(route('desk.answer', $checkup), ['advice' => 'Please eat less salt.'])->assertNotFound();
    }

    public function test_the_family_asks_and_reads_the_answer(): void
    {
        $this->pressure(151, 94);
        $this->ask(['question' => 'Help', 'agree' => null])->assertSessionHasErrors(['question', 'agree']);     // agree: the doctor may see the report
        $this->ask()->assertRedirect(route('checkups', $this->person));

        $this->logInAs($this->doctor->user)->get(route('desk'))->assertViewHas('waiting', fn ($waiting) => $waiting->count() === 1);
        $this->get(route('desk.show', $checkup = Checkup::first()))->assertOk()->assertSee('151/94')->assertSee($checkup->question);
        $this->assertSame('seen', $checkup->refresh()->status);
        $this->answer($checkup, ['next_visit' => '2027-01-10'])->assertRedirect(route('desk'));
        $page = $this->family()->get(route('checkups', $this->person))->assertSee(['Dr. Farhana Islam', 'Please eat less salt.', '10 January']);
        $page->assertDontSee('Dr. Dr.');                     // she wrote the title into her name
    }

    public function test_only_verified_doctors_can_be_chosen_and_asked(): void
    {
        $this->doctor()->update(['specialty' => 'Kidney']);
        foreach (['pending', 'rejected', 'suspended'] as $status) {
            $this->ask(doctor: $doctor = $this->doctor($status))->assertNotFound();
            $this->get(route('checkup.create', [$this->person, $doctor]))->assertNotFound();
        }

        $list = fn (array $filter) => $this->get(route('checkups', [$this->person, ...$filter]))->viewData('doctors')->pluck('doctor.specialty')->all();
        $this->assertEqualsCanonicalizing(['Heart', 'Kidney'], $list([]));
        $this->assertSame(['Kidney'], $list(['specialty' => 'Kidney']));

        $this->doctor->user->forceFill(['blocked_at' => now()])->save();            // can not log in, so she could never answer
        $this->assertSame(['Kidney'], $list([]));
        $this->ask()->assertNotFound();
    }

    public function test_one_open_question_for_each_doctor_is_enough(): void
    {
        $this->ask();
        $this->ask()->assertSessionHasErrors('question');
        $this->ask(doctor: $this->doctor())->assertSessionHasNoErrors();

        $this->answer(Checkup::first());
        $this->ask()->assertSessionHasNoErrors();            // after an answer the family can ask again
        $this->clockIs('2027-01-25 12:01');
        $this->ask()->assertSessionHasNoErrors();            // and after 30 days without one
    }

    public function test_the_report_is_closed_after_30_days_or_when_the_family_closes_the_question(): void
    {
        [$first, $second] = [$this->checkup($this->doctor), $this->checkup($this->doctor)];
        $this->assertClosedFor($this->doctor(), $first);     // another doctor never sees it
        $this->family()->post(route('checkup.close', [$this->person, $second]))->assertRedirect();
        $this->assertClosedFor($this->doctor, $second);

        $this->clockIs('2027-01-25 11:59');
        $this->get(route('desk.show', $first))->assertOk();
        $this->clockIs('2027-01-25 12:01');
        $this->assertClosedFor($this->doctor, $first);
    }

    public function test_the_report_is_closed_for_a_doctor_who_is_not_verified_any_more(): void
    {
        $checkup = $this->checkup($this->doctor);

        foreach (['suspended', 'pending', 'rejected'] as $status) {
            $this->doctor->forceFill(['status' => $status])->save();
            $this->assertClosedFor($this->doctor, $checkup);
        }
    }

    public function test_an_answer_can_be_corrected_and_keeps_its_first_time(): void
    {
        $this->answer($checkup = $this->checkup($this->doctor));
        $this->clockIs('18:00');
        $this->answer($checkup, ['advice' => 'Ok', 'next_visit' => '2026-12-26'])->assertSessionHasErrors(['advice', 'next_visit']);
        $this->answer($checkup, ['advice' => 'Less salt and a walk every day.']);

        $this->assertSame(['12:00', 'Less salt and a walk every day.'], [$checkup->refresh()->answered_at->format('H:i'), $checkup->advice]);
    }

    public function test_the_advice_stays_when_the_doctor_leaves(): void
    {
        $this->answer($checkup = $this->checkup($this->doctor));
        $this->delete(route('account.destroy'), ['confirm_password' => 'secret123'])->assertRedirect(route('home'));

        $this->family()->get(route('checkups', $this->person))->assertOk()->assertSee('Please eat less salt.');
        $this->get(route('today', $this->person))->assertOk();
        $this->post(route('checkup.complaint', [$this->person, $checkup]), ['reason' => 'He asked for money.'])->assertNotFound();
        $this->post(route('checkup.close', [$this->person, $checkup]))->assertSessionHasNoErrors();
    }

    public function test_a_complaint_lowers_the_score_only_when_the_admin_agrees(): void
    {
        $this->answer($checkup = $this->checkup($this->doctor));
        $complain = fn () => $this->family()->post(route('checkup.complaint', [$this->person, $checkup]), ['reason' => 'He asked for money.'])->assertSessionHasNoErrors();
        [$complain(), $complain()];                          // a second tap is no second complaint, it would cost 25 points more
        $this->assertSame([1, 100], [Complaint::count(), $this->score()]);

        $this->logInAs($admin = $this->user('admin'))->post(route('admin.complaint', Complaint::first()), ['status' => 'upheld']);
        $this->assertSame(75, $this->score());
        $this->person->owner->delete();                      // the complaint stays when the member leaves
        $this->logInAs($admin)->get(route('admin'))->assertOk()->assertSee('He asked for money.');
    }

    public function test_a_question_counts_for_the_score_after_72_hours_or_with_its_answer(): void
    {
        $this->checkup($this->doctor);
        $this->post(route('checkup.close', [$this->person, $this->checkup($this->doctor)]));         // closed at once: never counts
        $this->clockIs('2026-12-29 11:59');
        $this->assertNull($this->score());
        $this->clockIs('2026-12-29 12:01');
        $this->assertSame(40, $this->score());

        // Answers after 5 and after 100 hours: two of three questions answered (27 points), half of the answers within a day (20).
        collect([5, 100])->each(fn ($hours) => $this->checkup($this->doctor, ['answered_at' => now()->addHours($hours)]));
        $this->assertSame(87, $this->score());
    }
}
