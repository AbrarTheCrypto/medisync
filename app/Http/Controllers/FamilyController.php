<?php

namespace App\Http\Controllers;

use App\Models\Access;
use App\Models\Person;
use Illuminate\Http\Request;

/**
 * Who may see a profile. The owner decides, and every change is written in the history.
 * A profile without an owner is looked after by the person who made it, until the owner link is used (InviteController).
 */
class FamilyController extends Controller
{
    public function index(Person $person)
    {
        return view('family.index', [
            'person' => $person->load('creator', 'accesses.user'),
            'history' => $person->activities()->with('user')->limit(20)->get(),
            'waiting' => $person->invites()->open()->latest('id')->get(),
        ]);
    }

    public function change(Request $request, Person $person, Access $access)
    {
        $level = $request->validate(['level' => ['required', 'in:view,manage']])['level'];
        $access->update(['level' => $level]);
        $person->log('access.'.$level, $access->user->name);

        return back()->with('done', __('Permission changed'));
    }

    public function remove(Person $person, Access $access)
    {
        $person->log('access.removed', $access->user->name);
        $access->delete();

        // The card opens without a login, so whoever kept its code can still open it.
        return back()->with('done', $person->card_code
            ? __('Permission removed. Anyone who has the code of the emergency card can still open the card. You can make a new code there.')
            : __('Permission removed'));
    }

    /** A helper can also step back without asking the owner. */
    public function leave(Request $request, Person $person)
    {
        $access = $person->accesses()->where('user_id', $request->user()->id)->firstOrFail();
        $access->delete();
        $person->log('access.left', $request->user()->name);

        return redirect()->route('app')->with('done', __('You left this profile'));
    }
}
