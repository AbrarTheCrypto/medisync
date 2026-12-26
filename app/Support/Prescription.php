<?php

namespace App\Support;

use App\Models\Person;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Process;

/**
 * Reads the photo of a printed prescription and returns its medicines in the same order.
 *
 * The letters are read by Tesseract, a free program on our own server, so the photo goes to nobody else. It reads every
 * photo three times: in English (best for the names), in Bangla and English together, and in Bangla alone (best for ১+০+১).
 * A dose counts only when the last two readings agree, or when just one of them makes sense. In all other cases the box
 * stays empty and the family writes it from the paper, because a wrong dose is worse than none.
 */
class Prescription
{
    /** What stands in front of a name. The first letter is a capital one: "2 drops in each nostril" is not a name. */
    private const TABLET = 'T(?:ab(?:let|s)?|AB(?:LET|S)?)|ট্যাব(?:লেট)?';

    private const CAPSULE = 'C(?:ap(?:sule|s)?|AP(?:SULE|S)?)|ক্যাপ(?:সুল)?';

    /** These are not counted in tablets, so the app leaves them to the family. */
    private const OTHER = 'S(?:yp|YP|yrup|YRUP|usp(?:ension)?|USP|pray|PRAY|achet|ACHET)|I(?:nj(?:ection)?|NJ|nsulin|nhaler|NHALER)|D(?:rops?|ROPS?)|C(?:ream|REAM)|O(?:int(?:ment)?|INT)|G(?:el|EL)|L(?:otion|OTION)|সিরাপ|ইনজেকশন|ড্রপ|মলম|ক্রিম|ইনহেলার';

    private const STRENGTH = '\d+(?:\.\d+)?(?:\/\d+(?:\.\d+)?|\s?(?:mg|mcg|gm?|ml|iu|%)(?![\p{L}\/]))';

    /** Nobody takes more than four tablets at once. A higher number was read wrong. */
    private const MOST = 4;

    /** Is Tesseract on this computer, with its data for Bangla? */
    public static function canRead(): bool
    {
        return rescue(fn () => str_contains(Process::run(['tesseract', '--list-langs'])->output(), "\nben"), false, report: false);
    }

    /**
     * The medicines on this picture (JPEG or PNG): name (empty: not readable), shape (null: it is not a tablet),
     * dose (null: not clear) and sure (false: look twice).
     */
    public static function read(string $picture): array
    {
        $file = tempnam(sys_get_temp_dir(), 'photo');
        file_put_contents($file, $picture);

        try {
            return self::medicines(self::lines($file, 'eng'), self::lines($file, 'ben+eng'), self::lines($file, 'ben'));
        } finally {
            unlink($file);
        }
    }

    /** The invented prescription of the demo. Where Tesseract is missing, the result that it gave once comes from a file. */
    public static function sample(): array
    {
        return self::canRead()
            ? self::read(file_get_contents(public_path('img/prescription.jpg')))
            : json_decode(file_get_contents(resource_path('demo/prescription.json')), true);
    }

    /** Lets Tesseract read the picture. One entry for every line: its text, how far down it stands and how high the letters are. */
    private static function lines(string $picture, string $languages): array
    {
        $table = Process::timeout(30)->env(['OMP_THREAD_LIMIT' => '1'])->run([
            'tesseract', $picture, 'stdout', '-l', $languages,
            '--psm', '6',                                    // the page is one block, so a dose far to the right stays on its line
            '-c', 'thresholding_method=2',                   // a phone photo has shadows: black and white are decided place by place
            'tsv',
        ])->throw()->output();
        $lines = [];

        foreach (array_slice(explode("\n", trim($table)), 1) as $row) {
            [$level, , $block, $paragraph, $line, , , $top, , $height, , $word] = array_pad(explode("\t", $row), 12, '');

            if ($level === '5' && trim($word) !== '') {
                $lines["$block.$paragraph.$line"][] = ['word' => $word, 'y' => $top + $height / 2, 'height' => $height];
            }
        }

        return collect($lines)->map(fn ($words) => [
            'text' => self::repair(implode(' ', array_column($words, 'word'))),
            'y' => collect($words)->median('y'), 'height' => collect($words)->median('height'),
        ])->sortBy('y')->values()->all();
    }

    /** In small print ১ looks like ) or > and ০ like o. Between plus signs they can only be numbers. */
    private static function repair(string $text): string
    {
        $cell = '[\d০-৯oO)>dlI|]';

        return preg_replace_callback("/(?<![\\p{L}\\p{N}])$cell(?:[:.\\s]*[+-][:.\\s]*$cell){2,3}(?![\\p{L}\\p{N}])/u", function ($found) {
            return strtr(preg_replace('/[:.\s]/', '', $found[0]), ['o' => '0', 'O' => '0', ')' => '1', '>' => '1', 'd' => '1', 'l' => '1', 'I' => '1', '|' => '1']);
        }, $text);
    }

    /** Puts names and doses together. A dose stands on the line of the name or below it, before the next name. */
    public static function medicines(array $english, array $both, array $bangla): array
    {
        $names = self::names($english, $both);

        return $names->map(function ($one, $i) use ($names, $both, $bangla) {
            $from = $one['y'] - $one['height'] / 2;
            $to = isset($names[$i + 1]) ? $names[$i + 1]['y'] - $one['height'] / 2 : INF;
            $below = fn ($line) => $line['y'] > $from && $line['y'] < $to;
            $dose = self::agree(self::dose(array_filter($both, $below)), self::dose(array_filter($bangla, $below)));

            return [
                'name' => $one['name'], 'shape' => $one['shape'],
                'dose' => $dose['dose'], 'sure' => $dose['sure'] && $one['name'] !== '',
            ];
        })->all();
    }

    /** The names from top to bottom. Both readings look for them. Where they found the same line, the longer name wins. */
    private static function names(array $english, array $both): Collection
    {
        $names = [];

        foreach (collect([...self::namesIn($english), ...self::namesIn($both)])->sortBy('y') as $one) {
            $last = array_key_last($names);

            if ($last === null || $one['y'] - $names[$last]['y'] > $one['height'] * .8) {
                $names[] = $one;
            } elseif (mb_strlen($one['name']) > mb_strlen($names[$last]['name'])) {
                $names[$last] = $one;
            }
        }

        return collect($names);
    }

    /** Every line with a medicine on it. In a narrow column the name, or only its "120 mg", stands on the next line. */
    private static function namesIn(array $lines): array
    {
        $names = [];

        foreach ($lines as $i => $line) {
            $one = self::name($line['text']);

            $rest = $one && $one['name'] === '' ? '\p{Lu}\p{L}{3,}(?: \p{L}+)? ' : '(?<![\d.\/])';

            if ($one && ! preg_match('/\d/', $one['name']) && preg_match('/'.$rest.self::STRENGTH.'$/u', $lines[$i + 1]['text'] ?? '', $found)) {
                $one['name'] = trim($one['name'].' '.$found[0]);
            }

            $one && $names[] = [...$line, ...$one];
        }

        return $names;
    }

    /** "2. TAB. AMLODIPINE 5mg  1+0+0" is Amlodipine 5 mg, a tablet. A line without a medicine gives nothing. */
    private static function name(string $text): array
    {
        $before = '/(?<![\p{L}\p{M}])(?:(?<tablet>'.self::TABLET.')|(?<capsule>'.self::CAPSULE.')|(?<other>'.self::OTHER.'))(?![\p{L}\p{M}])[.,:]?\s*(?<name>.*)$/u';

        if (! preg_match($before, $text, $found) && ! preg_match('/(?<!\d)\d{1,2}\s?[.)]\s*(?<name>\p{Lu}.*?'.self::STRENGTH.'.*)$/u', $text, $found)) {
            return [];
        }

        // Cut behind the strength, or in front of the dose.
        $name = preg_match('/^.*?\p{L}.*?'.self::STRENGTH.'/iu', $found['name'], $short) ? $short[0] : preg_split('/(?:^|\s)[\d০-৯½]\s?[+-]/u', $found['name'])[0];

        // "25 25mg" becomes "25 mg" and ACE XR becomes Ace XR.
        $name = preg_replace(['/(\d)(mg|mcg|gm?|ml|iu)$/i', '/\b(\d+) \1(?= )/', '/\s+/'], ['$1 $2', '$1', ' '], $name);
        $name = preg_replace_callback('/^\p{Lu}{3,}\b|\b\p{Lu}{4,}\b/u', fn ($word) => mb_convert_case($word[0], MB_CASE_TITLE), $name);
        $name = trim($name, ' .,:;|-');

        return [
            'name' => preg_match_all('/\p{L}/u', $name) < 3 ? '' : mb_substr($name, 0, 80),         // empty: there is a medicine, but its name can not be read
            'shape' => match (true) { ! empty($found['other']) => null, ! empty($found['capsule']) => 'capsule', default => 'round' },
        ];
    }

    /** The first dose in these lines that makes sense, together with the words of its line */
    private static function dose(array $lines): ?array
    {
        return collect($lines)->map(fn ($line) => DosePattern::find($line['text']))
            ->first(fn ($dose) => $dose && max(self::tablets($dose)) <= self::MOST);
    }

    /** Compares the two readings. Whatever they contradict each other in stays open. */
    private static function agree(?array $a, ?array $b): array
    {
        $both = $a && $b;
        [$a, $b] = [$a ?? $b, $b ?? $a];                     // when only one of them makes sense it counts, but somebody has to look twice

        if (! $a || self::tablets($a) !== self::tablets($b)) {
            return ['dose' => null, 'sure' => false];
        }

        $same = fn ($part) => $a[$part] === null || $b[$part] === null || $a[$part] === $b[$part];
        $rest = fn ($pattern) => fn ($reading) => preg_match($pattern, $reading['rest']) === 1;
        $food = $same('food') ? $a['food'] ?? $b['food'] ?? 'any' : 'any';
        $days = $same('days') ? $a['days'] ?? $b['days'] : null;

        // Look twice when both have a word that we do not know, when a length was there but could not be read, and at lengths like 64 days.
        $isOdd = collect([$a, $b])->every($rest('/\p{L}[\p{L}\p{M}]{2}/u'))
            || ($days === null && collect([$a, $b])->contains($rest('/দিন|মাস|সপ্তাহ|day|week|month/u')))
            || ($days % 5 && $days % 7 && $days !== 3);

        return [
            'dose' => [...self::tablets($a), 'every' => $a['every'] ?? $b['every'] ?? 1, 'food' => $food, 'days' => $days],
            'sure' => $both && $same('every') && $same('food') && $same('days') && ! $isOdd,
        ];
    }

    /** Morning, noon, evening and night of a dose */
    private static function tablets(array $dose): array
    {
        return array_map('floatval', array_intersect_key($dose, array_flip(Person::SLOTS)));
    }
}
