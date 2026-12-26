<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Writes down the day of the last visit, and logs out an account that an admin has blocked. */
class LastSeen
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user?->blocked_at) {
            // From here on this is a visitor without an account: first aid stays open, everything else leads to the log in page.
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $request->session()->flash('blocked', true);
        } elseif ($user && ! $user->seen_on?->isToday()) {
            $user->forceFill(['seen_on' => today()])->save();
        }

        return $next($request);
    }
}
