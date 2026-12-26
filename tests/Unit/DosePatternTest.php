<?php

namespace Tests\Unit;

use App\Support\DosePattern;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/** The short line of a prescription: "1+0+1 after food 7 days". */
class DosePatternTest extends TestCase
{
    /** The four numbers are morning, noon, evening and night. */
    #[DataProvider('doses')]
    public function test_it_reads_the_tablets_of_a_day(string $text, array $tablets): void
    {
        $dose = DosePattern::read($text);

        $this->assertEquals($tablets, [$dose['morning'], $dose['noon'], $dose['evening'], $dose['night']]);
    }

    public static function doses(): array
    {
        return [
            'three numbers have no evening' => ['1+0+1', [1, 0, 0, 1]], 'four numbers' => ['1+2+3+4', [1, 2, 3, 4]],
            'Bangla digits' => ['১+০+১', [1, 0, 0, 1]], 'minus signs' => ['1-0-1', [1, 0, 0, 1]], 'spaces' => ['1 + 0 + 1', [1, 0, 0, 1]],
            'half tablets' => ['½+0.5+1½', [0.5, 0.5, 0, 1.5]], 'half tablets as 1/2' => ['1/2+0+1/2', [0.5, 0, 0, 0.5]],
        ];
    }

    #[DataProvider('words')]
    public function test_it_reads_the_words_behind_the_dose(string $part, string $words, int|string|null $meaning): void
    {
        $this->assertSame($meaning, DosePattern::read('1+0+1 '.$words)[$part]);
    }

    /** The letter য় can be one sign or two. Both look the same. */
    public static function words(): array
    {
        return [
            ['food', '', 'any'], ['food', 'before food', 'before'], ['food', 'খাবারের আগে', 'before'],
            ['food', 'খাবারের পর', 'after'], ['food', 'খাবার পর', 'after'],
            ['food', "খাও\u{09DF}ার পরে", 'after'], ['food', "খাও\u{09AF}\u{09BC}ার পরে", 'after'],
            ['food', 'with food', 'with'], ['food', 'খাবারের সাথে', 'with'], ['food', 'empty stomach', 'empty'], ['food', 'খালি পেটে', 'empty'],
            ['every', '', 1], ['every', 'alternate days', 2], ['every', 'একদিন পর পর', 2], ['every', 'once a week', 7], ['every', 'সপ্তাহে ১ দিন', 7],
            ['every', 'monthly', 30], ['every', 'মাসে ১ বার', 30],
            ['days', '', null], ['days', '1 day', 1], ['days', '7days', 7], ['days', '৩ সপ্তাহ', 21], ['days', '2 months', 60],
        ];
    }

    public function test_the_form_gets_the_numbers_and_the_words_to_say_it_back(): void
    {
        $this->getJson(route('dose.read', ['text' => '১+০+½ খাবারের পরে ৭ দিন']))->assertOk()->assertExactJson([
            'morning' => 1, 'noon' => 0, 'evening' => 0, 'night' => 0.5, 'food' => 'after', 'every' => 1, 'days' => 7,
            'say' => 'Understood: Morning 1, Night ½, after food, 7 days',
        ]);
        $this->getJson(route('dose.read', ['text' => 'after food']))->assertOk()->assertJsonStructure(['error']);
    }

    /** A wrong dose is worse than no answer. So one unknown word is enough to say no. */
    #[DataProvider('unclear')]
    public function test_it_says_no_to_an_unclear_text(string $text): void
    {
        $this->assertNull(DosePattern::read($text));
    }

    public static function unclear(): array
    {
        return [
            'nothing' => [''], 'only words' => ['after food'], 'only a length' => ['7 days'], 'two numbers' => ['1+0'], 'five numbers' => ['1+1+1+1+1'],
            'no tablet at all' => ['0+0+0'], 'too many tablets' => ['99+0+1'], 'a third of a tablet' => ['1/3+0+1/3'], 'a date' => ['26-12-2026'],
            'a strength' => ['Amlodipine 5-1-0-0'], 'only when it is needed' => ['1+0+1 if fever'], 'the same in Bangla' => ['১+০+১ জ্বর হলে'],
            'two kinds of food' => ['1+0+1 before food after food'], 'two lengths' => ['1+0+1 5-7 days'], 'three days a week' => ['1+0+1 সপ্তাহে ৩ দিন'],
        ];
    }
}
