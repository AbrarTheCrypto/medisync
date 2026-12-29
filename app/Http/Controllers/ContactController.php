<?php

namespace App\Http\Controllers;

use App\Mail\Letter;
use App\Support\Post;
use Illuminate\Http\Request;

/** "Write to us": a message goes by mail to the people who run the site. Nothing is stored. */
class ContactController extends Controller
{
    /** Only when mails can be sent, and when the server knows where to (SUPPORT_EMAIL). */
    public static function open(): bool
    {
        return Post::works() && config('app.support');
    }

    public function show()
    {
        abort_unless(self::open(), 404);

        return view('contact');
    }

    public function send(Request $request)
    {
        abort_unless(self::open(), 404);
        $known = $request->user()?->isGuest() === false;                 // an account has its address already
        $data = $request->validate([
            'message' => ['required', 'string', 'min:10', 'max:1500'],
            'email' => $known ? [] : ['required', 'email', 'max:255'],
        ]);

        // People do not see the box "website". Only a program fills it in, and it hears the same friendly answer.
        if (! $request->filled('website')) {
            $email = $known ? $request->user()->email : $data['email'];
            $sent = Post::send(config('app.support'), Letter::question($email, $data['message'], proven: $known && $request->user()->email_verified_at));

            if (! $sent) {
                return back()->withInput()->withErrors(['limit' => __('No mail can be sent right now. Try again in an hour.')]);
            }
        }

        return redirect()->route('contact')->with('done', __('Sent. The answer comes by mail.'));
    }
}
