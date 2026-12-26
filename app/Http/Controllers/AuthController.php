<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SampleFamily;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Register, log in, log out and set a new password. */
class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login', ['invited' => $this->invited()]);
    }

    /** Did this visitor come here from an invite link? Then the page says why an account is needed. */
    private function invited(): bool
    {
        return str_contains((string) session('url.intended'), '/invite/');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        // A family stays logged in on its own phone. A doctor or the admin may sit at a computer that others use too.
        $family = User::where('email', $data['email'])->value('role') === 'member';

        if (! Auth::attempt($data, remember: $family)) {
            // The same words for a wrong email and a wrong password, so nobody can find out who has an account.
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => __('The email or the password is not right. Try again.')]);
        }

        if ($request->user()->blocked_at) {                  // only who typed the right password gets to read this
            Auth::logout();

            return back()->withInput($request->only('email'))->with('blocked', true);
        }

        $request->session()->regenerate();

        return redirect()->intended($request->user()->homeUrl());
    }

    public function showRegister()
    {
        return view('auth.register', ['invited' => $this->invited()]);
    }

    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', PasswordRule::defaults()],
            'role' => ['required', 'in:member,doctor'],         // nobody can register as admin
        ]);

        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = $data['role'];

        try {
            $user->save();
        } catch (UniqueConstraintViolationException) {       // the same form came twice at the same moment
            return redirect()->route('login')->withInput($request->only('email'));
        }

        Auth::login($user, remember: $user->role === 'member');
        $request->session()->regenerate();

        if ($user->role === 'member' && ! $this->invited()) {
            SampleFamily::for($user);                        // an empty app explains nothing
        }

        return redirect()->intended($user->homeUrl());
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgot()
    {
        // A live site without a mailbox can not send a link. Then the page says so.
        return view('auth.forgot', ['sendsMail' => ! (app()->isProduction() && config('mail.default') === 'log')]);
    }

    public function sendReset(Request $request)
    {
        $request->validate(['email' => ['required', 'email']]);
        rescue(fn () => Password::sendResetLink($request->only('email')));

        // Always the same answer: also when there is no such account, or when the mail server does not answer.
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
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        });

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('login')->with('done', __('The new password works now. Log in with it.'))
            : back()->withErrors(['email' => __('This link does not work any more. Ask for a new one.')]);
    }
}
