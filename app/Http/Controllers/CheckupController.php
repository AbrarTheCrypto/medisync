<?php

namespace App\Http\Controllers;

use App\Http\Middleware\Known;
use App\Models\Checkup;
use App\Models\Doctor;
use App\Models\Person;
use App\Support\DoctorScore;
use App\Support\SampleDoctors;
use Illuminate\Http\Request;

/** The family's side: choose a checked doctor, ask, read the answer, close the question or complain. */
class CheckupController extends Controller
{
    public function index(Request $request, Person $person)
    {
        $doctors = Doctor::visibleTo($request->user())->where('status', 'verified')->whereRelation('user', 'blocked_at', null)
            ->when($request->query('specialty'), fn ($q, $specialty) => $q->where('specialty', $specialty))
            ->get()
            ->map(fn ($doctor) => (object) ['doctor' => $doctor, 'score' => DoctorScore::for($doctor)])
            ->sortBy(fn ($row) => [$row->doctor->isSample(), -($row->score ?? 50)])->values();      // real doctors first, new ones stand in the middle

        return view('checkups.index', [
            'person' => $person,
            'doctors' => $doctors,
            'checkups' => $person->checkups()->with('doctor.user')->get(),
        ]);
    }

    public function create(Request $request, Person $person, Doctor $doctor)
    {
        $this->mayAsk($request, $person, $doctor);

        if (! $doctor->isSample() && ! $request->user()->isKnown()) {
            return Known::ask($request);                    // a real doctor gets questions only from real accounts
        }

        return view('checkups.create', ['person' => $person, 'doctor' => $doctor, 'score' => DoctorScore::for($doctor)]);
    }

    public function store(Request $request, Person $person, Doctor $doctor)
    {
        $this->mayAsk($request, $person, $doctor);

        if (! $doctor->isSample() && ! $request->user()->isKnown()) {
            return Known::ask($request);
        }

        $data = $request->validate([
            'question' => ['required', 'string', 'min:10', 'max:1000'],
            'agree' => $doctor->isSample() ? [] : ['accepted'],                                      // the doctor will see the report
        ]);

        $sent = $person->oneAtATime(function () use ($request, $person, $doctor, $data) {
            $waiting = $person->checkups()->where('doctor_id', $doctor->id)->whereNull('answered_at')->get();

            if ($waiting->contains(fn ($checkup) => $checkup->isOpen())) {
                return false;
            }

            $question = $person->checkups()->create([
                'doctor_id' => $doctor->id,
                'asked_by' => $request->user()->id,
                'question' => $data['question'],
                'status' => 'sent',
            ]);
            $person->log('doctor.asked', $doctor->name());

            if ($doctor->isSample()) {                      // nobody sits at the other end, the app answers at once
                $question->update(['status' => 'answered', 'advice' => SampleDoctors::answer($doctor, $person, $data['question']), 'seen_at' => now(), 'answered_at' => now()]);
            }

            return true;
        });

        if (! $sent) {
            return back()->withInput()->withErrors(['question' => __('This doctor already has an open question from you. Wait for the answer first.')]);
        }

        return redirect()->route('checkups', $person)->with('done', $doctor->isSample() ? __('The answer is here') : __('Sent to the doctor'));
    }

    /** The doctor can not open the report after this. */
    public function close(Person $person, Checkup $checkup)
    {
        $checkup->update(['status' => 'closed']);
        $person->log('doctor.closed', $checkup->doctorName());

        return back()->with('done', __('Closed. The doctor can not see the report any more.'));
    }

    public function complain(Request $request, Person $person, Checkup $checkup)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:10', 'max:500']]);
        abort_if($checkup->doctor === null, 404);
        $complaint = ['user_id' => $request->user()->id, 'reason' => $data['reason']];
        $this->justSaved($checkup->doctor->complaints(), $complaint) ?? $checkup->doctor->complaints()->create($complaint);

        return back()->with('done', __('Sent to the admin'));
    }

    /** Only a checked doctor of the same room who can log in. A real doctor gets no questions about invented people. */
    private function mayAsk(Request $request, Person $person, Doctor $doctor): void
    {
        abort_if($person->is_sample && ! $doctor->isSample(), 403);
        abort_if($doctor->status !== 'verified' || $doctor->user->blocked_at || $doctor->user->demo_room !== $request->user()->demo_room, 404);
    }
}
