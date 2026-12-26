<?php

namespace App\Support;

use App\Mail\Letter;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * A new account that waits for the code from the mail. It waits in the session of the visitor (on the server, encrypted),
 * nothing is in the database yet. So nobody can open an account with the email address of somebody else.
 */
class SignUp
{
    public const MINUTES = 15;

    private const TRIES = 5;

    /** $form: name, email, password and role. False when no mail could be sent. */
    public static function begin(array $form): bool
    {
        return self::sendCode([...$form, 'password' => Hash::make($form['password'])]);
    }

    /** The same form, a new code */
    public static function again(): bool
    {
        return self::sendCode(self::waiting());
    }

    public static function waiting(): ?array
    {
        return session('sign-up');
    }

    /** Is the code still good? After some wrong tries or some minutes only a new code helps. */
    public static function open(): bool
    {
        return self::waiting()['tries'] < self::TRIES && now()->timestamp < self::waiting()['until'];
    }

    /** The new user when the code is right */
    public static function user(string $code): ?User
    {
        if (! self::open()) {
            return null;
        }

        $form = self::waiting();
        session(['sign-up' => ['tries' => $form['tries'] + 1] + $form]);

        if (! hash_equals($form['code'], $code)) {
            return null;
        }

        session()->forget('sign-up');

        return self::make($form, proven: true);
    }

    /** $proven: a code or Google has shown that the email address belongs to this person. */
    public static function make(array $form, bool $proven = false): User
    {
        $user = new User(['name' => $form['name'], 'email' => $form['email'], 'password' => $form['password'] ?? null]);
        $user->forceFill([
            'role' => $form['role'] === 'doctor' ? 'doctor' : 'member',                 // nobody can sign up as an admin
            'google_id' => $form['google_id'] ?? null,
            'email_verified_at' => $proven ? now() : null,
        ])->save();

        return $user;
    }

    private static function sendCode(array $form): bool
    {
        $known = User::where('email', mb_strtolower($form['email']))->exists();
        $code = (string) random_int(100000, 999999);
        session(['sign-up' => ['code' => $known ? 'none' : $code, 'tries' => 0, 'until' => now()->addMinutes(self::MINUTES)->timestamp] + $form]);

        // The page looks the same for an address that already has an account. Only its owner reads it in the mail.
        return Post::send($form['email'], $known ? Letter::alreadyHere() : Letter::code($code));
    }
}
