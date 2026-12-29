<?php

namespace App\Support;

use App\Http\Middleware\BlockAbusers;
use App\Mail\Letter;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/** Every mail leaves through this door. So nobody can fill a mailbox, and the free mails of a day last for everybody. */
class Post
{
    private const HOUR = 3600;

    /** Without a key for a mail server (MAIL_PASSWORD) mails would only land in a file on the server. */
    public static function works(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array']);
    }

    /** The mail service sends 100 mails a day for free, Gmail 500. */
    private static function aDay(): int
    {
        return config('mail.mailers.smtp.host') === 'smtp.gmail.com' ? 400 : 95;
    }

    /** False when the mail did not leave: too many, or the mail server gave no answer. */
    public static function send(string $email, Letter $letter): bool
    {
        // The invented doctors have no mailbox. And an address with a space, a quote or a bracket in it is a trick against the mail server.
        if (str_ends_with($email, '.invalid') || ! preg_match('/^[^\s"<>()\[\],:;\\\\]+@[^\s"<>()\[\],:;\\\\]+$/u', $email)) {
            return false;
        }

        $limits = [
            ["mail to $email", $email === config('app.support') ? 30 : 5, self::HOUR],       // "Write to us" may bring more than five questions in an hour
            ['mail from '.BlockAbusers::address(request()), 40, self::HOUR],          // a whole class can sit behind one address
            ['mails of a day from '.BlockAbusers::address(request()), intdiv(self::aDay(), 2), 24 * self::HOUR],      // but it never gets all mails of a day
            ['mail', self::aDay(), 24 * self::HOUR],
        ];

        foreach ($limits as [$name, $most]) {
            if (RateLimiter::tooManyAttempts($name, $most)) {
                return false;
            }
        }

        foreach ($limits as [$name, , $seconds]) {
            RateLimiter::hit($name, $seconds);
        }

        return rescue(function () use ($email, $letter) {
            Mail::to($email)->send($letter);
            Cache::forget('mail:failed');

            return true;
        }, function () {
            Cache::put('mail:failed', now(), now()->addDay());          // the admin sees it on the page System (SystemCheck)

            return false;
        });
    }
}
