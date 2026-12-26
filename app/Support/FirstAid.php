<?php

namespace App\Support;

use Illuminate\Support\Collection;

/**
 * The first aid and health tips. Every topic is one file in resources/first-aid/ with the words in Bangla and English
 * and the sources. To add a topic, add a file. No database is needed, so the pages open fast and work without login.
 */
class FirstAid
{
    /** These come first, in this order. The first page and the emergency page show only them. */
    public const FIRST = ['stroke', 'heart-attack', 'cpr', 'drowning', 'snake-bite', 'choking', 'bleeding', 'burns'];

    /** A symptom that somebody types leads to one of these topics. */
    private const WORDS = [
        'heart-attack' => ['chest', 'বুকে', 'বুক ব্য', 'buke'],
        'stroke' => ['numb', 'weak arm', 'speaking', 'not speak', "can't speak", 'অবশ', 'হাত বা পা দুর্বল', 'কথা বলতে কষ্ট', 'মুখ বেঁকে'],
        'asthma' => ['breath', 'শ্বাস'],
        'unconscious' => ['faint', 'unconscious', 'অজ্ঞান'],
    ];

    /** These hold one of the words above but are no sign. The Bangla ones: of course, at last, belief, breast milk. */
    private const HARMLESS = ['number', 'speaking to the doctor', 'অবশ্য', 'অবশেষ', 'বিশ্বাস', 'বুকের দুধ'];

    public static function all(): Collection
    {
        $files = collect(glob(resource_path('first-aid/*.php')))->keyBy(fn ($file) => basename($file, '.php'));

        return collect(self::FIRST)->merge($files->keys())->unique()->map(fn ($slug) => self::read($files[$slug]));
    }

    public static function first(): Collection
    {
        return self::all()->take(count(self::FIRST));
    }

    public static function find(string $slug): ?object
    {
        $file = resource_path("first-aid/$slug.php");

        return preg_match('/^[a-z-]+$/', $slug) && is_file($file) ? self::read($file) : null;
    }

    /** What to do after a pressure or a sugar reading, for example steps('high2'): now, home, dont, danger, later, again, call */
    public static function steps(string $group): object
    {
        $steps = (require resource_path('steps.php'))[$group];

        return (object) [...$steps[isBangla() ? 'bn' : 'en'], ...$steps];
    }

    /** The topic that fits the words of a symptom, or null. */
    public static function topicFor(string $note): ?string
    {
        $note = str_ireplace(self::HARMLESS, '', $note);

        foreach (self::WORDS as $slug => $words) {
            foreach ($words as $word) {
                if (mb_stripos($note, $word) !== false) {
                    return $slug;
                }
            }
        }

        return null;
    }

    /** One file, in the language of the page. */
    private static function read(string $file): object
    {
        $topic = require $file;

        return (object) [
            'slug' => basename($file, '.php'),
            ...$topic[isBangla() ? 'bn' : 'en'],
            ...$topic,
            'search' => $topic['bn']['title'].' '.$topic['bn']['words'].' '.$topic['en']['title'].' '.$topic['en']['words'],
        ];
    }
}
