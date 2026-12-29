<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** The log in and sign up pages: for everybody without an account, also for a guest who already uses the app (Support/Guest). */
class Visitor
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        return $user && ! $user->isGuest() ? redirect($user->homeUrl()) : $next($request);
    }
}
