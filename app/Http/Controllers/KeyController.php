<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\SecondKey;
use Illuminate\Http\Request;

/** The second step of the admin (Support/SecondKey): connect the phone once, and type its code at every log in. */
class KeyController extends AuthController
{
    /** After the right password: the code from the phone, please. */
    public function ask(Request $request)
    {
        return $this->half($request) ? view('auth.key') : redirect()->route('login');
    }

    public function check(Request $request)
    {
        $admin = $this->half($request);

        if (! $admin) {
            return redirect()->route('login');
        }

        if (! SecondKey::opens($admin, $this->typed($request))) {
            return $this->wrong();
        }

        $request->session()->forget('half');

        return $this->enter($request, $admin);
    }

    /** The first time: scan the code with the phone and type what it shows. */
    public function create(Request $request)
    {
        if (SecondKey::has($request->user())) {
            return redirect()->route('admin');
        }

        $secret = $request->session()->get('new-key') ?? SecondKey::fresh();
        $request->session()->put('new-key', $secret);

        return view('admin.key', ['secret' => $secret, 'link' => SecondKey::link($request->user(), $secret)]);
    }

    public function store(Request $request)
    {
        $secret = $request->session()->get('new-key');

        if (! $secret || SecondKey::has($request->user()) || SecondKey::fits($secret, $this->typed($request)) === null) {
            return $this->wrong();
        }

        SecondKey::save($request->user(), $secret);
        $request->session()->forget('new-key');

        return redirect()->route('admin')->with('done', __('Your phone is connected. From now on the log in asks for its code.'));
    }

    /** Who has typed the right password in the last five minutes. */
    private function half(Request $request): ?User
    {
        $half = $request->session()->get('half');

        return $half && now()->timestamp < $half['until'] ? User::whereNull('blocked_at')->find($half['id']) : null;
    }

    private function typed(Request $request): string
    {
        return preg_replace('/\D/', '', (string) $request->input('code'));
    }

    private function wrong()
    {
        return back()->withErrors(['code' => __('This code is not right. Type the one that the phone shows now.')]);
    }
}
