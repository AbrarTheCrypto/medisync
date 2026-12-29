<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** For everything that reaches other people: invitations, blood, real doctors, reminders. It needs an account with a proven email address. */
class Known
{
    public function handle(Request $request, Closure $next)
    {
        return $request->user()->isKnown() ? $next($request) : self::ask($request);
    }

    /** A guest opens an account first, somebody with an unproven address gets a code. After that he comes back to this page. */
    public static function ask(Request $request)
    {
        $guest = $request->user()->isGuest();
        $why = $guest ? __('This needs an account. Everything you have written comes along.') : __('First show that this email address is yours.');

        return $request->expectsJson()
            ? response()->json(['message' => $why], 403)
            : redirect()->guest(route($guest ? 'register' : 'address'))->with('why', $why);
    }
}
