<?php

namespace App\Support;

use App\Mail\Letter;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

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

    /** For an account that was opened without a code: the same code, and then the address belongs to it. */
    public static function prove(User $user, string $email): bool
    {
        return self::sendCode(['user' => $user->id, 'email' => $email]);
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
        return now()->timestamp < self::waiting()['until'] && Tickets::left(self::waiting()['id'], self::TRIES);
    }

    /** Why a code did not open the account */
    public static function problem(): string
    {
        return self::waiting() && self::open() ? __('This code is not right. Look at the newest mail and type the six digits.') : __('This code does not work any more. Get a new one.');
    }

    /** The new user when the code is right */
    public static function user(string $code): ?User
    {
        $form = self::waiting();
        $mayTry = self::open() && Tickets::take($form['id'], self::TRIES, self::MINUTES * 60);

        if (! $mayTry || ! hash_equals($form['code'], $code)) {
            return null;
        }

        session()->forget('sign-up');

        return isset($form['user']) ? self::proven($form) : self::make($form, proven: true);
    }

    private static function proven(array $form): ?User
    {
        // While the code was on its way somebody else may have opened an account with this address.
        $taken = User::where('email', mb_strtolower($form['email']))->whereKeyNot($form['user'])->exists();
        $user = $taken ? null : User::find($form['user']);
        $user?->forceFill(['email' => $form['email'], 'email_verified_at' => now()])->save();

        return $user;
    }

    /** $proven: a code or Google has shown that the email address belongs to this person. */
    public static function make(array $form, bool $proven = false): User
    {
        $doctor = $form['role'] === 'doctor';
        $user = $doctor ? new User : Guest::current() ?? new User;                      // a guest keeps his row, and with it everything he has written
        $user->fill(['name' => $form['name'], 'email' => $form['email'], 'password' => $form['password'] ?? null])->forceFill([
            'role' => $doctor ? 'doctor' : 'member',                                    // nobody can sign up as an admin
            'google_id' => $form['google_id'] ?? null,
            'email_verified_at' => $proven ? now() : null,
        ])->save();

        return $user;
    }

    private static function sendCode(array $form): bool
    {
        $known = User::where('email', mb_strtolower($form['email']))->whereKeyNot($form['user'] ?? 0)->exists();
        $code = (string) random_int(100000, 999999);

        // The page looks the same for an address that already has an account. Only its owner reads it in the mail.
        if (! Post::send($form['email'], $known ? Letter::alreadyHere() : Letter::code($code))) {
            return false;                                   // the code from the last mail stays good
        }

        session(['sign-up' => ['id' => 'code '.Str::random(20), 'code' => $known ? 'none' : $code, 'until' => now()->addMinutes(self::MINUTES)->timestamp] + $form]);

        return true;
    }
}
