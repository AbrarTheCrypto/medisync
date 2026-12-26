<?php

namespace App\Support;

use App\Http\Middleware\BlockAbusers;
use App\Mail\Letter;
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

    /** False when the mail did not leave: too many, or the mail server gave no answer. */
    public static function send(string $email, Letter $letter): bool
    {
        if (str_ends_with($email, '.invalid')) {             // the invented doctors have no mailbox
            return false;
        }

        $limits = [
            ["mail to $email", 5, self::HOUR],
            ['mail from '.BlockAbusers::address(request()), 40, self::HOUR],          // a whole class can sit behind one address
            ['mail', 95, 24 * self::HOUR],                                            // the mail service sends 100 a day for free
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

            return true;
        }, false);
    }
}
