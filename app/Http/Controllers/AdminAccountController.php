<?php

namespace App\Http\Controllers;

use App\Models\Decision;
use App\Models\Person;
use App\Models\User;
use Illuminate\Http\Request;

/** Who has an account, and who has to stay outside. No whole email address, no name of a profile and no health data. */
class AdminAccountController extends Controller
{
    public const PER_PAGE = 30;

    public function index(Request $request)
    {
        $search = $request->query('search');

        return view('admin.accounts', [
            'search' => $search,
            'accounts' => User::visibleTo($request->user())
                ->select('id', 'name', 'email', 'role', 'created_at', 'seen_on', 'blocked_at')
                // How many profiles belong to this account: as the owner, or as the maker while there is no owner.
                ->addSelect(['profiles' => Person::selectRaw('count(*)')->where('is_sample', false)->whereRaw('coalesce(owner_id, created_by) = users.id')])
                // An email is only found when it is complete. With a part of it, somebody could guess the rest letter by letter.
                ->when($search, fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('email', mb_strtolower($search))))
                ->latest()->latest('id')->simplePaginate(self::PER_PAGE)->withQueryString(),
        ]);
    }

    /** From now on nobody can log in with this account, and what is open closes with the next click (Middleware/LastSeen). */
    public function block(Request $request, User $user)
    {
        $this->mayDecide($request, $user);
        $reason = $request->validate(['reason' => ['required', 'string', 'max:255']])['reason'];
        $user->forceFill(['blocked_at' => now()])->save();

        return back()->with('done', Decision::log('blocked', $user->name, $reason)->inWords());
    }

    public function unblock(Request $request, User $user)
    {
        $this->mayDecide($request, $user);
        $user->forceFill(['blocked_at' => null])->save();

        return back()->with('done', Decision::log('unblocked', $user->name)->inWords());
    }

    /** Only accounts from the list above. So never an admin, and never somebody of another practice room. */
    private function mayDecide(Request $request, User $user): void
    {
        abort_unless(User::visibleTo($request->user())->whereKey($user->id)->exists(), 404);
    }
}
