<?php

namespace App\Http\Controllers;

use App\Models\Person;
use App\Support\Certificate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;

/** The settings of the person who is logged in. */
class AccountController extends Controller
{
    public function show(Request $request)
    {
        return view('account', ['user' => $request->user()]);
    }

    /** The name or the easy screen. Each has a form of its own on the page. */
    public function update(Request $request)
    {
        $user = $request->user();
        $user->update($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:80'],
            'easy' => ['sometimes', 'boolean'],
        ]));

        // The admin has compared the name of a doctor with the register. Another name has to be compared again.
        if ($user->wasChanged('name') && $user->doctor?->status === 'verified') {
            $user->doctor->forceFill(['status' => 'pending'])->save();
        }

        return back()->with('done', __('Saved'));
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        $request->user()->update(['password' => $data['password']]);
        $request->session()->regenerate();

        return back()->with('done', __('Password changed'));
    }

    /** Deletes the account and every profile it owns. The password is asked once more. Who comes with Google types the email address. */
    public function destroy(Request $request)
    {
        $user = $request->user();
        $request->validate($user->google_id
            ? ['confirm_email' => ['required', 'in:'.$user->email]]
            : ['confirm_password' => ['required', 'current_password']]);

        Auth::logout();

        // Profiles that belong to nobody else go too. Profiles owned by someone else stay.
        Person::where('owner_id', $user->id)->delete();
        Person::where('created_by', $user->id)->whereNotNull('owner_id')->update(['created_by' => DB::raw('owner_id')]);
        Certificate::remove($user->doctor?->certificate);
        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('done', __('Your account and its data are deleted'));
    }
}
