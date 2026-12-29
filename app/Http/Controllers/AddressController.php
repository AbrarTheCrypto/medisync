<?php

namespace App\Http\Controllers;

use App\Support\Post;
use App\Support\SignUp;
use Illuminate\Http\Request;

/** For an account that was opened without a code: show that the email address is yours. A wrong address can be corrected on the way. */
class AddressController extends Controller
{
    public function show(Request $request)
    {
        return $this->needed($request) ? view('auth.address', ['email' => $request->user()->email]) : redirect()->route('account');
    }

    public function send(Request $request)
    {
        $email = $request->validate(['email' => ['required', 'email', 'max:255']])['email'];

        return $this->needed($request) && SignUp::prove($request->user(), $email) ? redirect()->route('address.code') : $this->noMail();
    }

    public function code(Request $request)
    {
        return $this->waiting($request) ? view('auth.code', ['email' => SignUp::waiting()['email'], 'to' => 'address']) : redirect()->route('address');
    }

    public function confirm(Request $request)
    {
        if (! $this->waiting($request)) {
            return redirect()->route('address');
        }

        if (! SignUp::user(preg_replace('/\D/', '', (string) $request->input('code')))) {
            return SignUp::waiting()
                ? back()->withErrors(['code' => SignUp::problem()])
                : redirect()->route('address')->withErrors(['email' => __('There is already an account with this email. Log in with the password.')]);
        }

        return redirect()->intended(route('account'))->with('done', __('Thank you. This address is yours.'));
    }

    public function again(Request $request)
    {
        return $this->waiting($request) && SignUp::again() ? back()->with('done', __('A new code is on its way.')) : $this->noMail();
    }

    private function needed(Request $request): bool
    {
        return Post::works() && ! $request->user()->isGuest() && ! $request->user()->email_verified_at;
    }

    /** Does the code that is on its way belong to this account? */
    private function waiting(Request $request): bool
    {
        return (SignUp::waiting()['user'] ?? null) === $request->user()->id;
    }

    private function noMail()
    {
        return back()->withInput()->withErrors(['limit' => __('No mail can be sent right now. Try again in an hour.')]);
    }
}
