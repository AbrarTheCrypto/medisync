<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/**
 * Five tries are five tickets. A ticket can be taken only once, also when a program sends a hundred tries at the same moment:
 * Cache::add() lets exactly one of them have it. A number in the session can not do that, because every request brings its own copy.
 */
class Tickets
{
    public static function take(string $for, int $most, int $seconds): bool
    {
        return collect(range(1, $most))->contains(fn ($n) => Cache::add("ticket $n for $for", true, $seconds));
    }

    public static function left(string $for, int $most): bool
    {
        return collect(range(1, $most))->contains(fn ($n) => ! Cache::has("ticket $n for $for"));
    }
}
