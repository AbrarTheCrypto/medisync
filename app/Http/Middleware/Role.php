<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Usage in routes: ->middleware('role:admin'). Anyone else goes to their own first page. */
class Role
{
    public function handle(Request $request, Closure $next, string $role)
    {
        if ($request->user()->role !== $role) {
            return $request->isMethod('get') ? redirect($request->user()->homeUrl()) : abort(403);
        }

        return $next($request);
    }
}
