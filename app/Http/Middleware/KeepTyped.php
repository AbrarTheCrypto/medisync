<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * A page was open for so long that the log in has ended, and then somebody presses "Save". The words are not lost: they wait
 * in the session (on the server, encrypted) and stand in the form again as soon as its page opens after the next log in.
 */
class KeepTyped
{
    /** Never kept, not even for a minute */
    public const SECRET = ['_token', 'password', 'current_password', 'confirm_password'];

    public function handle(Request $request, Closure $next)
    {
        $typed = $request->user() && $request->isMethod('get') ? $request->session()->get('typed') : null;

        if ($typed && $typed['page'] === $request->url()) {
            $request->session()->forget('typed');
            $request->session()->now('_old_input', $typed['words']);         // the forms read it with old()
            $request->session()->now('done', __('What you typed is still here. Look at it and press the button once more.'));
        }

        return $next($request);
    }

    /** Called when somebody without a log in is sent to the log in page (bootstrap/app.php): with a form, or right after one came back. */
    public static function keep(Request $request): void
    {
        [$page, $words] = $request->isMethod('get')
            ? [$request->url(), $request->old()]
            : [Str::before(url()->previous(), '?'), Arr::except($request->post(), self::SECRET)];

        if ($words) {
            $request->session()->put('typed', ['page' => $page, 'words' => $words]);
            $request->session()->flash('done', __('Your log in has ended. Log in again, everything you typed is kept.'));
        }
    }
}
