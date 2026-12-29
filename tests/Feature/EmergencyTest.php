<?php

namespace Tests\Feature;

use App\Http\Controllers\ReadingController;
use App\Models\Contact;
use App\Support\FirstAid;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** First aid, the phone numbers of the family and the card for the wallet. */
class EmergencyTest extends TestCase
{
    private function addNumber(string $phone)
    {
        return $this->post(route('contact.store', $this->person), ['name' => 'Rafi', 'phone' => $phone]);
    }

    /** Turns the card on or off and gives back its address. */
    private function card(int $on = 1): ?string
    {
        $this->post(route('card.toggle', $this->person), ['on' => $on])->assertSessionHasNoErrors();

        return $this->person->refresh()->card_code ? route('card', $this->person->card_code) : null;
    }

    /** A guest sees the public page, a member the same words inside the app. The page for no internet holds all topics, sw.js keeps it on the phone. */
    public function test_first_aid_is_open_to_everyone_in_both_languages(): void
    {
        foreach (['member en', 'member bn', 'guest en', 'guest bn'] as $visitor) {
            str_starts_with($visitor, 'guest') && $this->asGuest();
            app()->setLocale(substr($visitor, -2));
            [$list, $offline] = [$this->get(route('first-aid'))->assertOk(), $this->get(route('offline'))->assertOk()];

            foreach (FirstAid::all() as $topic) {
                $words = implode(' ', [$topic->bn['title'], $topic->bn['words'], $topic->en['title'], $topic->en['words']]);       // for the search box
                $list->assertSee($address = route('first-aid.show', $topic->slug))->assertSee('data-find="'.e($words).'"', false);
                $offline->assertSee([$topic->title, ...$topic->do, ...$topic->dont]);
                $this->get($address)->assertOk()->assertSee([$topic->title, ...$topic->signs, ...$topic->do, ...$topic->dont, ...$topic->sources]);
            }
        }

        collect(['nothing', 'STROKE', 'stroke.php'])->each(fn ($unknown) => $this->get("/first-aid/$unknown")->assertNotFound());
        $this->assertNull(FirstAid::find('../steps'));       // no other file of the app
    }

    public function test_the_most_important_topics_are_on_the_first_page_and_on_the_emergency_page(): void
    {
        foreach ([route('home'), route('emergency', $this->person)] as $address) {
            $page = $this->get($address)->assertOk();
            collect(FirstAid::FIRST)->each(fn ($slug) => $page->assertSee(route('first-aid.show', $slug)));
        }
    }

    #[DataProvider('words')]
    public function test_the_words_of_a_symptom_lead_to_a_topic(string $words, ?string $topic): void
    {
        $this->assertSame($topic, FirstAid::topicFor($words));
        $this->assertTrue($topic === null || FirstAid::find($topic) !== null);
    }

    /** The first three are the red buttons of the form, the last one is all the other buttons together. */
    public static function words(): array
    {
        return [
            ['Chest pain', 'heart-attack'], ['Weak arm or leg, trouble speaking', 'stroke'], ['Trouble breathing', 'asthma'],
            ['বুকে ব্যথা', 'heart-attack'], ['এক হাত অবশ', 'stroke'], ['শ্বাসকষ্ট', 'asthma'], ['she fainted', 'unconscious'], ['অজ্ঞান', 'unconscious'],
            ['নিশ্বাস নিতে কষ্ট', 'asthma'], ['বিশ্বাস করি না', null], ['অবশ্যই ডাক্তার দেখাব', null], ['বুক ধড়ফড়', null], ['বুকের দুধ কম', null],
            ['বুক ব্যথা', 'heart-attack'], ['numbness in the left arm', 'stroke'], ['difficulty speaking', 'stroke'], ['speaking to the doctor tomorrow', null],
            ['back pain', null], ['the numbers are higher than yesterday', null], [implode(', ', ReadingController::SYMPTOMS), null],
        ];
    }

    public function test_up_to_six_phone_numbers_can_be_saved(): void
    {
        collect(['', '12', 'call me', '0171234567890123456789'])->each(fn ($wrong) => $this->addNumber($wrong)->assertSessionHasErrors('phone'));
        collect(['+880 1712-345678', '০১৮১২৩৪৫৬৭৮', '999', '16263', '01712345671', '01712345672'])->each(fn ($right) => $this->addNumber($right));
        $this->assertSame(['+880 1712-345678', '01812345678', '999', '16263', '01712345671', '01712345672'], Contact::orderBy('id')->pluck('phone')->all());

        $this->addNumber('01712345673')->assertSessionHasErrors('name');
        $this->addNumber('01712345672')->assertSessionHasNoErrors();                                  // the same one again, by a second tap
        $this->assertDatabaseCount('contacts', 6);
        $this->delete(route('contact.destroy', [$this->person, Contact::first()]));
        $this->addNumber('01712345673')->assertSessionHasNoErrors();
    }

    public function test_a_stranger_sees_on_the_card_what_helps_and_nothing_else(): void
    {
        $this->person->update(['blood_group' => 'B+', 'allergies' => 'Penicillin', 'conditions' => 'Diabetes']);
        $this->addNumber('01712345678');
        $this->medicine();
        $this->medicine(['name' => 'Old medicine', 'ends_at' => '2026-12-20']);
        $this->pressure(151, 94, ['note' => 'After a fight']);

        $card = $this->card();
        $page = $this->asGuest()->get($card)->assertOk();
        collect(['Arif', 'B+', 'Penicillin', 'Diabetes', 'Metformin', '01712345678'])->each(fn ($help) => $page->assertSee($help));
        collect(['Old medicine', '151', 'After a fight', $this->person->owner->email])->each(fn ($secret) => $page->assertDontSee($secret));
    }

    public function test_the_card_is_off_until_the_owner_turns_it_on_and_a_new_code_stops_the_old_one(): void
    {
        $this->get('/card/null')->assertNotFound();
        [$old, $new] = [$this->card(), $this->card()];
        $this->get($old)->assertNotFound();
        $this->get($new)->assertOk();

        $this->helperOf($this->person, 'view');
        $this->delete(route('access.remove', [$this->person, $this->person->accesses()->first()]));
        $this->assertStringContainsString('emergency card', session('done'));            // whoever was removed may still have the code

        $this->assertNull($this->card(0));
        $this->get($new)->assertNotFound();
        $this->assertSame(['card.off', 'access.removed', 'card.on', 'card.on'], $this->person->activities()->pluck('action')->all());
    }
}
