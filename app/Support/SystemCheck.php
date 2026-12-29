<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Does everything run? One small function for every part of the site that can stop without anybody noticing.
 * Each one says: is it right (null: nothing to judge here), how it is now, and what to do when it is wrong.
 * A check never breaks the page. What does not work is wrong, and that is all.
 */
class SystemCheck
{
    /** Gigabytes. With less than this, soon no photo and no record can be saved any more. */
    private const SPACE = 1;

    public static function for(User $admin): array
    {
        return array_values(array_filter([
            self::database(),
            self::files(),
            self::reminders(),
            self::mail(),
            self::google(),
            self::photos(),
            ...($admin->demo_room ? [self::secret()] : [self::address(), self::space(), self::versions()]),
        ]));
    }

    private static function line(string $name, ?bool $ok, string $now, ?string $fix = null): object
    {
        return (object) ['name' => $name, 'ok' => $ok, 'now' => $now, 'fix' => $ok === false ? $fix : null];
    }

    private static function database(): object
    {
        $ok = rescue(fn () => DB::select('select 1') !== [], false, report: false);

        return self::line(__('Database'), $ok, $ok ? __('It answers.') : __('It does not answer.'),
            __('Start the database, and compare the lines with DB_ in the file .env.'));
    }

    /** Certificates, logins and the log are files in the folder storage. */
    private static function files(): object
    {
        $ok = rescue(fn () => Storage::disk('local')->put('check.txt', 'ok') && Storage::disk('local')->delete('check.txt'), false, report: false);

        return self::line(__('Files'), $ok, $ok ? __('They can be saved.') : __('They cannot be saved.'),
            __('Allow the web server to write into the folder storage.'));
    }

    /** The timetable in routes/console.php runs every minute and leaves the time here. */
    private static function reminders(): object
    {
        $last = Cache::get('reminders:last');

        return self::line(__('Reminders'), $last !== null && $last->gt(now()->subMinutes(5)),
            $last ? __('They ran last at :time.', ['time' => clock($last)]) : __('They did not run in the last hour, so no phone is reminded.'),
            __('Start the timetable of the site again: php artisan schedule:work'));
    }

    private static function mail(): object
    {
        $failed = Cache::get('mail:failed');

        return match (true) {
            ! Post::works() => self::line(__('Email'), false, __('It is not set up. New accounts open without a code, and nobody gets a link for a new password.'), __('Fill in the lines with MAIL_ in the file .env.')),
            $failed !== null => self::line(__('Email'), false, __('The last mail did not leave (:time).', ['time' => clock($failed)]), __('Compare MAIL_USERNAME and MAIL_PASSWORD. The reason stands in the log of the server.')),
            default => self::line(__('Email'), true, __('It is set up.')),
        };
    }

    private static function google(): object
    {
        $keys = count(array_filter(config('services.google')));

        return self::line(__('Log in with Google'), $keys ? $keys === 2 : null, [__('It is not set up. Email and password work.'), __('One of the two keys is missing.'), __('It is set up.')][$keys],
            __('Fill in the two lines with GOOGLE_ in the file .env.'));
    }

    private static function address(): object
    {
        if (! app()->isProduction()) {
            return self::line(__('Address'), null, __('This is a computer for development. On the live site https has to be on and debug off.'));
        }

        [$https, $debug] = [str_starts_with(config('app.url'), 'https://'), config('app.debug')];

        return self::line(__('Address'), $https && ! $debug, match (true) {
            ! $https => __('It does not start with https, so others in the same network can read along.'),
            $debug => __('Debug is on, so every error shows strangers how the site is built.'),
            default => __('It has https, and debug is off.'),
        }, __('In the file .env, APP_URL has to start with https:// and APP_DEBUG has to be false.'));
    }

    /** Only when the part that reads photos is there. It starts a program, so the answer is kept for five minutes. */
    private static function photos(): ?object
    {
        if (! method_exists(Prescription::class, 'canRead')) {
            return null;
        }

        $ok = rescue(fn () => Cache::remember('prescriptions:read', 300, fn () => Prescription::canRead()), false, report: false);

        return self::line(__('Photos of prescriptions'), $ok, $ok ? __('They can be read.') : __('They cannot be read.'),
            __('Until this works, families type their medicines by hand.'));
    }

    private static function space(): object
    {
        $free = round(@disk_free_space(storage_path()) / 1024 ** 3, 1);

        return self::line(__('Space on the disk'), $free >= self::SPACE, __(':n GB are free.', ['n' => num($free)]),
            __('Delete what nobody needs, or take a bigger disk.'));
    }

    private static function versions(): object
    {
        $database = rescue(fn () => ', '.DB::connection()->getDriverTitle().' '.DB::connection()->getServerVersion(), '', report: false);

        return self::line(__('Versions'), null, 'PHP '.PHP_VERSION.', Laravel '.app()->version().$database);
    }

    /** Everybody can open a practice room as its admin. What could help a stranger to attack the site is not told there. */
    private static function secret(): object
    {
        return self::line(__('Address, disk and versions'), null, __('Only the real admin sees these, because everybody can open this practice room.'));
    }
}
