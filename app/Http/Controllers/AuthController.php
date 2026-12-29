<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Guest;
use App\Support\Post;
use App\Support\SampleFamily;
use App\Support\SecondKey;
use App\Support\SignUp;
use App\Support\Tally;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Support\Timebox;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Open an account, log in, log out and set a new password. With Google: GoogleController. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login', ['invited' => $this->invited()]);
    }

    /** Did this visitor come here from an invite link? Then the page says why an account is needed. */
    protected function invited(): bool
    {
        return str_contains((string) session('url.intended'), '/invite/');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::validate($data)) {
            // The same words for a wrong email and a wrong password, so nobody can find out who has an account.
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('The email or the password is not right. Try again.')]);
        }

        $user = Auth::getLastAttempted();

        if ($user->blocked_at) {                             // only who typed the right password gets to read this
            return back()->withInput($request->only('email'))->with('blocked', true);
        }

        if (config('app.second_key') && SecondKey::has($user)) {        // the admin also types the code from his phone (KeyController)
            $request->session()->put('half', ['id' => $user->id, 'until' => now()->addMinutes(5)->timestamp]);

            return redirect()->route('key');
        }

        return $this->enter($request, $user);
    }

    public function showRegister(Request $request)
    {
        return view('auth.register', ['invited' => $this->invited(), 'role' => $request->query('as') === 'doctor' ? 'doctor' : 'member']);
    }

    /** Step 1: the form. A code goes to the email address, and the account is opened when the code comes back (step 2). */
    public function register(Request $request)
    {
        $form = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', ...(Post::works() ? [] : ['unique:users'])],
            'password' => ['required', 'string', PasswordRule::defaults()],
            'role' => ['required', 'in:member,doctor'],         // nobody can register as admin
        ]);

        if (! Post::works()) {                               // no mail server, as on a computer at home: no code
            return $this->open($request, fn () => SignUp::make($form));
        }

        return SignUp::begin($form) ? redirect()->route('register.code') : $this->noMail();
    }

    public function showCode()
    {
        return SignUp::waiting() ? view('auth.code', ['email' => SignUp::waiting()['email'], 'to' => 'register']) : redirect()->route('register');
    }

    /** Step 2: the code from the mail */
    public function confirm(Request $request)
    {
        if (! SignUp::waiting()) {
            return redirect()->route('register');
        }

        $code = preg_replace('/\D/', '', (string) $request->input('code'));

        return $this->open($request, fn () => SignUp::user($code)) ?? back()->withErrors(['code' => SignUp::problem()]);
    }

    public function sendCodeAgain()
    {
        if (! SignUp::waiting()) {
            return redirect()->route('register');
        }

        return SignUp::again() ? back()->with('done', __('A new code is on its way.')) : $this->noMail();
    }

    private function noMail()
    {
        return back()->withInput(request()->only('name', 'email', 'role'))
            ->withErrors(['limit' => __('No mail can be sent right now. Try again in an hour, or continue with Google.')]);
    }

    /** Opens a new account and logs in. $make returns the new user, or nothing. */
    protected function open(Request $request, Closure $make)
    {
        $guest = Guest::current();

        try {
            $user = $make();
        } catch (UniqueConstraintViolationException) {       // the same form came twice at the same moment
            return redirect()->route('login')->withInput($request->only('email'));
        }

        if (! $user) {
            return null;
        }

        Tally::add($guest ? 'joined' : 'new');

        if ($user->role === 'member' && ! $guest && ! $this->invited()) {
            SampleFamily::for($user);                        // an empty app explains nothing
        }

        return $this->enter($request, $user);
    }

    /**
     * Logs in. A family stays logged in on its own phone. A doctor or the admin may sit at a computer that others use too.
     * Whoever used the app without an account until now takes along the profiles he has made.
     */
    protected function enter(Request $request, User $user)
    {
        $guest = Guest::current();
        Auth::login($user, remember: $user->role === 'member');
        $request->session()->regenerate();

        if ($guest && $profiles = Guest::move($guest, $user)) {
            $request->session()->flash('done', trans_choice('{1} The profile from before is here too.|[2,*] The :count profiles from before are here too.', $profiles, ['count' => num($profiles)]));
        }

        return redirect()->intended($user->homeUrl());
    }

    public function logout(Request $request)
    {
        $guest = Guest::current();
        Auth::logout();
        $guest?->delete();                                   // nobody can come back to it
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot()
    {
        return view('auth.forgot', ['sendsMail' => Post::works()]);       // without a mail server the page says so
    }

    public function sendReset(Request $request)
    {
        $email = $request->validate(['email' => ['required', 'email']]);

        // Always the same answer after the same time: also when there is no such account, or when the mail server does not answer.
        (new Timebox)->call(fn () => rescue(fn () => Password::sendResetLink($email)), 3_000_000);

        return back()->with('done', __('If there is an account with this email, a link is on its way.'));
    }

    public function showReset(Request $request, string $token)
    {
        return view('auth.reset', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function reset(Request $request)
    {
        $data = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', PasswordRule::defaults()],
        ]);

        $status = Password::reset($data, function (User $user, string $password) {
            // The link came by mail, so the address belongs to this person.
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60), 'email_verified_at' => $user->email_verified_at ?? now()])->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('done', __('The new password works now. Log in with it.'))
            : back()->withErrors(['email' => __('This link does not work any more. Ask for a new one.')]);
    }
}
