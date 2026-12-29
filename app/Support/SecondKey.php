<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;

/**
 * The second step for the admin: a code with six digits from an app on his phone (Google Authenticator and others, RFC 6238).
 * The phone and this server know the same secret. Both mix it with the time, and every half minute that makes a new code.
 * The secret lies encrypted in a file on the server. Without the phone: php artisan admin:key admin@example.com
 */
class SecondKey
{
    private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function has(User $admin): bool
    {
        return is_file(self::file($admin));
    }

    /** A new secret: 32 letters that the app on the phone understands */
    public static function fresh(): string
    {
        return collect(range(1, 32))->map(fn () => self::LETTERS[random_int(0, 31)])->implode('');
    }

    /** What the code to scan says */
    public static function link(User $admin, string $secret): string
    {
        $name = rawurlencode(config('app.name'));

        return "otpauth://totp/$name:".rawurlencode($admin->email)."?secret=$secret&issuer=$name";
    }

    public static function save(User $admin, string $secret): void
    {
        $file = self::file($admin);
        is_dir(dirname($file)) || mkdir(dirname($file), 0700, true);
        file_put_contents($file, Crypt::encryptString($secret), LOCK_EX);
        chmod($file, 0600);
    }

    public static function remove(User $admin): void
    {
        @unlink(self::file($admin));
    }

    /** Is this the code that the phone shows now? Every code works only once, and there are five tries in five minutes. */
    public static function opens(User $admin, string $code): bool
    {
        $mayTry = self::has($admin) && Tickets::take("key of $admin->id", 5, 300);
        $time = $mayTry ? self::fits(Crypt::decryptString(file_get_contents(self::file($admin))), $code) : null;

        return $time !== null && Cache::add("key of $admin->id at $time", true, 120);
    }

    /** The half minute in which the code is right, or nothing. The clock of the phone may be half a minute off. */
    public static function fits(string $secret, string $code): ?int
    {
        $now = intdiv(now()->timestamp, 30);

        return collect([$now, $now - 1, $now + 1])->first(fn ($time) => hash_equals(self::code($secret, $time), $code));
    }

    public static function code(string $secret, int $time): string
    {
        $bits = collect(str_split($secret))->map(fn ($letter) => sprintf('%05b', strpos(self::LETTERS, $letter)))->implode('');
        $key = collect(str_split($bits, 8))->map(fn ($eight) => chr(bindec($eight)))->implode('');
        $mix = hash_hmac('sha1', pack('J', $time), $key, true);
        $number = unpack('N', $mix, ord($mix[19]) & 15)[1] & 0x7FFFFFFF;

        return str_pad((string) ($number % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    private static function file(User $admin): string
    {
        return Storage::disk('local')->path("keys/$admin->id");
    }
}
