<?php

namespace App\Http\Controllers;

use App\Models\BloodRequest;
use App\Models\User;
use App\Support\BloodBank;
use App\Support\BloodGroup;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * The blood bank. A family asks, and the donors who fit see it (Support/BloodBank).
 * Nobody sees a phone number until a donor taps "I can give". Then both see the one of the other.
 */
class BloodController extends Controller
{
    /** Open to everyone. A family member also sees the own requests, the donor card and who needs blood nearby. ?need and ?give open the form. */
    public function index(Request $request)
    {
        $user = $request->user()?->role === 'member' ? $request->user() : null;
        $donor = $user?->donor;

        if ($user && $request->hasAny(['need', 'give'])) {
            return view('blood.form', [
                'asks' => $request->has('need'),
                'group' => $request->query('need'),
                'donor' => $donor,
                'known' => $donor ?? $user->bloodRequests()->latest('id')->first(),      // district and phone are typed only once
            ]);
        }

        return view('blood.index', [
            'user' => $user,
            'donor' => $donor,
            'group' => in_array($request->query('group'), BloodGroup::groups(), true) ? $request->query('group') : $donor?->blood_group,
            'mine' => $user ? $user->bloodRequests()->open()->with('user', 'answers.donor.user')->orderBy('needed_on')->get() : collect(),
            'promised' => $donor ? BloodRequest::open()->whereRelation('answers', 'donor_id', $donor->id)->with('user')->get() : collect(),
            'nearby' => $donor ? BloodBank::requestsFor($donor)->whereDoesntHave('answers', fn ($q) => $q->where('donor_id', $donor->id))
                ->orderByRaw('blood_group = ? desc', [$donor->blood_group])->orderBy('needed_on')->limit(30)->get() : collect(),     // the own group first
        ]);
    }

    /** "I need blood" */
    public function ask(Request $request)
    {
        $noPhone = 'not_regex:/([0-9০-৯][ .\-]*){9}/u';      // or somebody could write the number of another person there for all to see
        $hint = __('No phone number here. Only a donor who says yes gets yours.');

        $data = $this->check($request, [
            'bags' => ['required', 'integer', 'between:1,10'],
            'hospital' => ['required', 'string', 'max:120', $noPhone],
            'needed_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:+30 days'],
            'note' => ['nullable', 'string', 'max:200', $noPhone],
        ], ['hospital.not_regex' => $hint, 'note.not_regex' => $hint]);

        DB::transaction(function () use ($request, $data) {
            $user = $request->user();
            User::whereKey($user->id)->touch();              // two taps at the same moment: the second one waits and then counts the first

            if ($this->justSaved($user->bloodRequests()->open(), $data)) {
                return;
            }

            $error = match (true) {
                $user->bloodRequests()->open()->count() >= BloodBank::OPEN => __('Three open requests are enough. Close one first.'),
                $user->bloodRequests()->where('created_at', '>', now()->subDay())->count() >= BloodBank::A_DAY => __('Five requests in one day are enough. Try again tomorrow.'),
                default => null,
            };

            if ($error) {
                throw ValidationException::withMessages(['blood_group' => $error]);
            }

            $user->bloodRequests()->create($data);
        });

        return $this->done(__('Sent. As soon as a donor says yes, the phone number is here.'));
    }

    /** Only the own request. The phone numbers are hidden again on both sides. */
    public function close(Request $request, string $id)
    {
        $request->user()->bloodRequests()->open()->findOrFail($id)->forceFill(['closed_at' => now()])->save();

        return $this->done(__('Closed. The phone numbers are hidden again.'));
    }

    /** "I can give". The same rule as for the list decides again, so nobody can answer by typing an address. */
    public function answer(Request $request, string $id)
    {
        $donor = $request->user()->donor;
        $blood = $donor ? BloodBank::requestsFor($donor)->find($id) : null;

        if (! $blood) {
            return $this->done(__('This request is closed or does not fit your card. Thank you for wanting to help.'));
        }

        $blood->answers()->firstOrCreate(['donor_id' => $donor->id]);

        return $this->done(__('Thank you. Call now and ask when to come.'));
    }

    public function takeBack(Request $request, string $id)
    {
        $request->user()->donor?->answers()->where('blood_request_id', $id)->delete();

        return $this->done(__('Taken back. The phone numbers are hidden again.'));
    }

    /** A new donor card, or a change of the old one */
    public function saveCard(Request $request)
    {
        $donor = $request->user()->donor()->updateOrCreate([], $this->check($request, [
            'last_given_on' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before_or_equal:today'],
        ]));

        if ($donor->wasChanged(['blood_group', 'district'])) {
            $donor->answers()->delete();                     // promised with another card, that does not count any more
        }

        return $this->done(__('Card saved. When somebody nearby needs your blood, you see it here.'));
    }

    /** One tap on the card */
    public function tapCard(Request $request)
    {
        $tap = $request->validate(['tap' => ['required', 'in:pause,ready,gave']])['tap'];
        $request->user()->donor()->update(match ($tap) {
            'pause' => ['is_ready' => false],
            'ready' => ['is_ready' => true],
            'gave' => ['last_given_on' => today()->toDateString()],
        });

        return $this->done($tap === 'gave' ? __('Thank you. The app asks you again in four months.') : __('Saved'));
    }

    public function deleteCard(Request $request)
    {
        $request->user()->donor()->delete();

        return $this->done(__('Your donor card is deleted'));
    }

    /** What both forms have in common */
    private function check(Request $request, array $more, array $messages = []): array
    {
        $request->merge(['phone' => preg_replace('/[\s\-]/', '', (string) $request->input('phone'))]);

        return $request->validate([
            'blood_group' => ['required', Rule::in(BloodGroup::groups())],
            'district' => ['required', Rule::in(array_keys(BloodBank::districts()))],
            'phone' => ['required', 'regex:/^(\+?88)?01[0-9]{9}$/'],                 // a mobile number, never 999 or a health line
            ...$more,
        ], $messages);
    }

    private function done(string $message): RedirectResponse
    {
        return redirect()->route('blood')->with('done', $message);
    }
}
