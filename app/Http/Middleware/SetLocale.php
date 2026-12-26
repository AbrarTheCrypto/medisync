<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Bangla or English, from the cookie that the language button sets. */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $language = $request->cookie('language');

        if (in_array($language, ['bn', 'en'], true)) {
            app()->setLocale($language);
        }

        return $next($request);
    }
}
