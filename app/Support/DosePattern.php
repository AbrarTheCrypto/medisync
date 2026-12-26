<?php

namespace App\Support;

use App\Models\Person;

/**
 * Reads a dose the way Bangladeshi doctors write it:
 *
 *   1+0+1                       morning, noon, night
 *   ১+০+০+১                     morning, noon, evening, night
 *   1+0+1 খাবারের পরে ৭ দিন      with food and length
 *   0+0+1 সপ্তাহে ১ দিন          once a week
 *
 * One word that is not in the lists below, and the answer is null. Then the family taps the times itself,
 * because a wrong dose is worse than no answer.
 */
class DosePattern
{
    private const FOOD = [
        'before' => ['before food', 'before meals', 'before meal', 'before eating', 'খাবারের আগে', 'খাবার আগে', 'খাওয়ার আগে'],
        'after' => ['after food', 'after meals', 'after meal', 'after eating', 'খাবারের পরে', 'খাবারের পর', 'খাবার পরে', 'খাবার পর', 'খাওয়ার পরে', 'খাওয়ার পর', 'ভরা পেটে'],
        'with' => ['with food', 'with meals', 'with meal', 'খাবারের সাথে', 'খাবারের সঙ্গে'],
        'empty' => ['on empty stomach', 'empty stomach', 'খালি পেটে'],
    ];

    /** Days from one dose to the next */
    private const EVERY = [
        2 => ['every other day', 'alternate days', '1 দিন পর পর', 'এক দিন পর পর', 'একদিন পর পর', 'একদিন পরপর'],
        7 => ['once a week', 'weekly', 'সপ্তাহে 1 দিন', 'সপ্তাহে এক দিন', 'সপ্তাহে একদিন', 'সপ্তাহে 1 বার', 'সপ্তাহে একবার'],
        30 => ['once a month', 'monthly', 'মাসে 1 দিন', 'মাসে এক দিন', 'মাসে একদিন', 'মাসে 1 বার', 'মাসে একবার'],
    ];

    private const LENGTH = ['days' => 1, 'day' => 1, 'দিন' => 1, 'weeks' => 7, 'week' => 7, 'সপ্তাহ' => 7, 'months' => 30, 'month' => 30, 'মাস' => 30];

    /** Words that change nothing: it goes on, tablet, times */
    private const FILLERS = 'চলবে|চলতে থাকবে|to be continued|continued?|cont|contd|ট্যাবলেট|tablets?|করে|for|x|×|\*';

    /** Returns morning, noon, evening, night, food, every and days, or null when the text is not clear. */
    public static function read(string $text): ?array
    {
        $dose = self::find($text);

        // The line has to start with the numbers, and there may be no word that we do not know.
        return $dose && $dose['before'] === '' && $dose['rest'] === '' ? [
            ...array_intersect_key($dose, array_flip(Person::SLOTS)),
            'every' => $dose['every'] ?? 1, 'food' => $dose['food'] ?? 'any', 'days' => $dose['days'],
        ] : null;
    }

    /** Looks for a dose anywhere in a line. "before" and "rest" are the words around it that mean nothing to us. */
    public static function find(string $text): ?array
    {
        $text = self::clean($text);
        $n = '((?!0\d)\d{1,2}(?:\.\d+)?|\d?[½¼¾])';         // 1 or 0.5 or 1½, but not 01
        $isLength = ' ?(?:'.implode('|', array_keys(self::LENGTH)).')';

        // Three or four numbers with the same sign between them, 1+0+1 or 1 - 0 - 1. In "1 - 0 - 1 - 5 days" and "1 - 0 - 1 - 5 - 7 days" the 5 is not one of them.
        $pattern = "/(?<![\\d.½¼¾+\\/-])(?<!\\d [+-] )$n(\\+| ?- ?)$n\\2$n(?:\\2$n(?!$isLength|\\2\\d))?(?![\\d.½¼¾\\/]|\\2\\d+(?!\\d|$isLength))/u";

        if (! preg_match($pattern, $text, $found, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        [$all, $start] = $found[0];
        $found = array_column($found, 0);

        // Three numbers have no evening: 1+0+1 is morning, noon, night.
        $dose = array_map(self::number(...), [$found[1], $found[3], isset($found[5]) ? $found[4] : '0', $found[5] ?? $found[4]]);

        if (max($dose) > 10 || array_sum($dose) === 0.0) {
            return null;
        }

        $rest = substr($text, $start + strlen($all));
        $about = ['every' => self::take(self::EVERY, $rest), 'food' => self::take(self::FOOD, $rest), 'days' => self::takeDays($rest)];
        $rest = preg_replace('/(?<![\p{L}\p{M}])(?:'.self::FILLERS.')(?![\p{L}\p{M}])/u', ' ', $rest);

        return [
            ...array_combine(Person::SLOTS, $dose), ...$about,
            'before' => substr($text, 0, $start), 'rest' => trim(preg_replace('/[\s,.।():=|_+-]+/u', ' ', $rest)),
        ];
    }

    /** Writes it again the way it stands on a prescription: 1+0+1 খাবারের পরে ৭ দিন */
    public static function inShort(array $dose): string
    {
        $tablets = array_map(units(...), array_map('floatval', array_intersect_key($dose, array_flip(Person::SLOTS))));

        if ($dose['evening'] == 0) {
            unset($tablets['evening']);
        }

        return implode(' ', array_filter([
            implode('+', $tablets),
            $dose['every'] > 1 ? __('every.'.$dose['every']) : null,
            $dose['food'] !== 'any' ? __('food.'.$dose['food']) : null,
            $dose['days'] ? __(':n days', ['n' => num($dose['days'])]) : null,
        ]));
    }

    /** Says it back: "morning 1, night 1, after food, 7 days". So a mistake is seen at once. */
    public static function inWords(array $dose): string
    {
        $words = [];

        foreach (Person::SLOTS as $slot) {
            if ($dose[$slot] > 0) {
                $words[] = __($slot).' '.units($dose[$slot]);
            }
        }

        if ($dose['food'] !== 'any') {
            $words[] = __('food.'.$dose['food']);
        }

        if ($dose['every'] > 1) {
            $words[] = __('every.'.$dose['every']);
        }

        if ($dose['days']) {
            $words[] = __(':n days', ['n' => num($dose['days'])]);
        }

        return implode(', ', $words);
    }

    /** Small letters, 1 instead of ১, one space, and the letter য় always stored in the same way */
    private static function clean(string $text): string
    {
        $text = strtr(mb_strtolower(latinDigits($text)), ["\u{09DF}" => "\u{09AF}\u{09BC}", '–' => '-', '—' => '-', '1/2' => '½', '1/4' => '¼', '3/4' => '¾']);

        return trim(preg_replace(['/\s+/u', '/ ?\+ ?/'], [' ', '+'], $text));
    }

    /** Finds one of the phrases, cuts it out of the text and returns what it means. */
    private static function take(array $meanings, string &$text): int|string|null
    {
        foreach ($meanings as $meaning => $phrases) {
            // A photo is often read without the small spaces: aftermeal
            $pattern = '/'.implode('|', array_map(fn ($phrase) => str_replace(' ', ' ?', self::clean($phrase)), $phrases)).'/u';

            if (preg_match($pattern, $text)) {
                $text = preg_replace($pattern, ' ', $text, 1);

                return $meaning;
            }
        }

        return null;
    }

    /** "7 days", "৭ দিন", "2 weeks" */
    private static function takeDays(string &$text): ?int
    {
        if (! preg_match('/(?<!\d)(\d{1,3}) ?('.implode('|', array_keys(self::LENGTH)).')(?![\p{L}\p{M}])/u', $text, $found)) {
            return null;
        }

        $text = str_replace($found[0], ' ', $text);
        $days = (int) $found[1] * self::LENGTH[$found[2]];

        return $days >= 1 && $days <= 365 ? $days : null;
    }

    /** ½ is 0.5 and 1½ is 1.5 */
    private static function number(string $text): float
    {
        return (float) $text + (['½' => .5, '¼' => .25, '¾' => .75][mb_substr($text, -1)] ?? 0);
    }
}
