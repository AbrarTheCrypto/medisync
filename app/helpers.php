<?php

use Illuminate\Support\Carbon;

/*
| Small helpers for the views. Bangla pages show Bangla digits and say
| the part of the day, the way people read a clock at home: রাত ১০:০০
*/

const BANGLA_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

/** The date library still writes January and hour the old way. The first word can be stored in two ways. */
const OLD_SPELLINGS = ["জানু\u{09DF}ারী" => 'জানুয়ারি', "জানু\u{09AF}\u{09BC}ারী" => 'জানুয়ারি', 'ঘন্টা' => 'ঘণ্টা'];

function isBangla(): bool
{
    return app()->getLocale() === 'bn';
}

/** 128 becomes ১২৮ on a Bangla page. */
function num(string|int|float|null $value): string
{
    $value = is_float($value) ? (string) round($value, 2) : (string) $value;

    return isBangla() ? strtr($value, [...BANGLA_DIGITS, ...OLD_SPELLINGS]) : $value;
}

/** ১২৮ becomes 128, so people can type either kind of digit. */
function latinDigits(string $value): string
{
    return strtr($value, array_combine(BANGLA_DIGITS, range(0, 9)));
}

/** Tablets: 0.5 becomes ½ */
function units(float $value): string
{
    $whole = (int) floor($value);
    $part = ['0.5' => '½', '0.25' => '¼', '0.75' => '¾'][(string) round($value - $whole, 2)] ?? null;

    if ($part === null) {
        return num($value);
    }

    return ($whole > 0 ? num($whole) : '').$part;
}

/** 14:00 becomes দুপুর ২:০০ or 2:00 PM */
function clock(Carbon|string $time): string
{
    $time = is_string($time) ? Carbon::createFromFormat('H:i', $time) : $time;

    return isBangla() ? dayPart($time->hour).' '.num($time->format('g:i')) : $time->format('g:i A');
}

function dayPart(int $hour): string
{
    return match (true) {
        $hour >= 4 && $hour < 6 => 'ভোর',
        $hour >= 6 && $hour < 12 => 'সকাল',
        $hour >= 12 && $hour < 15 => 'দুপুর',
        $hour >= 15 && $hour < 18 => 'বিকাল',
        $hour >= 18 && $hour < 20 => 'সন্ধ্যা',
        default => 'রাত',
    };
}

/** ২৬ ডিসেম্বর, or শনিবার, ২৬ ডিসেম্বর with the weekday */
function day(Carbon $date, bool $weekday = false): string
{
    return num($date->translatedFormat($weekday ? 'l, j F' : 'j F'));
}

/** শুক্র or Fri, for the narrow place under a ring */
function shortDay(Carbon $date): string
{
    return isBangla() ? ['রবি', 'সোম', 'মঙ্গল', 'বুধ', 'বৃহ.', 'শুক্র', 'শনি'][$date->dayOfWeek] : $date->format('D');
}

/** আজ, গতকাল or a date */
function nearDay(Carbon $date): string
{
    return match (true) {
        $date->isToday() => __('Today'),
        $date->isYesterday() => __('Yesterday'),
        default => day($date),
    };
}

/** The letters that this phone has chosen on the settings page: large, huge, or nothing for the usual size. */
function textSize(): string
{
    $size = request()->cookie('size');

    return in_array($size, ['large', 'huge'], true) ? $size : '';
}

/** A file from public/, with its date in the link so that browsers fetch a new version after a change. */
function file_url(string $path): string
{
    return asset($path).'?v='.@filemtime(public_path($path));
}
