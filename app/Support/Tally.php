<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

/**
 * How many visitors started without an account, and how many opened one, on each day. Only numbers, nothing about a person.
 * Every day has a small file for each number, and every visitor is one dot in it. So the size of the file is the number.
 */
class Tally
{
    /** guests: started without an account. joined: opened an account after that. new: opened one directly. */
    public const KINDS = ['guests', 'joined', 'new'];

    public static function add(string $kind): void
    {
        $file = self::file(today()->toDateString(), $kind);
        rescue(function () use ($file) {
            is_dir(dirname($file)) || mkdir(dirname($file), 0700, true);
            file_put_contents($file, '.', FILE_APPEND);
        });
    }

    public static function of(string $kind, int $days): int
    {
        return collect(range(0, $days - 1))->sum(fn ($ago) => (int) @filesize(self::file(today()->subDays($ago)->toDateString(), $kind)));
    }

    private static function file(string $day, string $kind): string
    {
        return Storage::disk('local')->path("tally/$day-$kind");
    }
}
