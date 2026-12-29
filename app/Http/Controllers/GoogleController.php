<?php

namespace App\Http\Controllers;

use App\Mail\Letter;
use App\Models\User;
use App\Support\Post;
use App\Support\SignUp;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * "Continue with Google", without a package:
 *   1. go()    sends the visitor to Google, with a secret word (state) that stays in the session
 *   2. back()  Google sends the visitor back with a code. Our server changes the code at Google for a card that says who it is.
 * We ask for the name and the email address, nothing else. The password never comes to us.
 */
class GoogleController extends AuthController
{
    public function go(Request $request)
    {
        abort_unless(config('services.google.id'), 404);

        $google = ['state' => Str::random(40), 'nonce' => Str::random(40), 'proof' => Str::random(64), 'role' => $request->query('as')];
        $request->session()->put('google', $google);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.http_build_query([
            'client_id' => config('services.google.id'),
            'redirect_uri' => route('google.back'),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $google['state'],
            'nonce' => $google['nonce'],
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $google['proof'], true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',                    // a family shares phones: always ask which account
        ]));
    }

    public function back(Request $request)
    {
        $google = $request->session()->pull('google');       // it works only once
        $right = $google && $request->filled('code') && hash_equals($google['state'], (string) $request->query('state'));
        $card = $right ? $this->card((string) $request->query('code'), $google) : null;

        if (! $card) {
            return $this->sorry(__('Google did not finish. Please try again.'));
        }

        $user = User::where('google_id', $card['sub'])->first() ?? $this->connect($card);

        return match (true) {
            $user === false => $this->sorry(__('There is already an account with this email. Log in with the password.')),
            $user === null => $this->newAccount($request, $card, $google['role']),
            $user->blocked_at !== null => redirect()->route('login')->with('blocked', true),
            default => $this->enter($request, $user),
        };
    }

    /** The card comes straight from Google to our server, so it is real. Still: is it for us, for this visit, and is the address proven? */
    private function card(string $code, array $google): ?array
    {
        $answer = rescue(fn () => Http::asForm()->timeout(10)->post('https://oauth2.googleapis.com/token', [
            'client_id' => config('services.google.id'),
            'client_secret' => config('services.google.secret'),
            'redirect_uri' => route('google.back'),
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $google['proof'],
        ])->json('id_token'), report: false);

        $card = json_decode(base64_decode(strtr(explode('.', (string) $answer)[1] ?? '', '-_', '+/')), true) ?? [];
        $right = in_array($card['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
            && ($card['exp'] ?? 0) > now()->timestamp
            && ($card['aud'] ?? null) === config('services.google.id')
            && ($card['nonce'] ?? null) === $google['nonce']
            && ($card['email_verified'] ?? false) === true;

        return $right ? $card : null;
    }

    /** An account with the same email address becomes the account of this Google user. Null: there is none. False: not without the password. */
    private function connect(array $card): User|false|null
    {
        $user = User::where('email', mb_strtolower($card['email']))->first();

        if (! $user) {
            return null;
        }

        // Only for its own addresses Google knows for sure who has them today. Another one may have a new owner.
        if ($user->google_id || ! (str_ends_with($user->email, '@gmail.com') || isset($card['hd']))) {
            return false;
        }

        // Whoever made this account has never proven the address. Another password ends the old one and every log in that is still open.
        if (! $user->email_verified_at) {
            $user->forceFill(['password' => Str::random(60), 'remember_token' => Str::random(60), 'email_verified_at' => now()]);
        }

        $user->forceFill(['google_id' => $card['sub']])->save();

        return $user;
    }

    private function newAccount(Request $request, array $card, ?string $role)
    {
        $name = Str::limit(trim($card['name'] ?? '') ?: Str::before($card['email'], '@'), 80, '');
        $answer = $this->open($request, fn () => SignUp::make(['name' => $name, 'email' => $card['email'], 'google_id' => $card['sub'], 'role' => $role], proven: true));

        if ($request->user() && Post::works()) {
            Post::send($card['email'], Letter::welcome($request->user()->firstName()));
        }

        return $answer;
    }

    private function sorry(string $text)
    {
        return redirect()->route('login')->withErrors(['email' => $text]);
    }
}
