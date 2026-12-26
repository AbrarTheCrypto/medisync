<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\Decision;
use App\Models\Doctor;
use App\Support\Certificate;
use App\Support\DoctorScore;
use App\Support\SystemCheck;
use Illuminate\Http\Request;

/**
 * The admin checks doctors and decides about complaints. Health data is not shown here at all.
 * The accounts are in AdminAccountController, the state of the site is in AdminSystemController.
 */
class AdminController extends Controller
{
    /** What needs a decision, the oldest first, and below it what was decided. */
    public function index(Request $request)
    {
        $admin = $request->user();
        $doctors = Doctor::visibleTo($admin)->get();

        return view('admin.index', [
            'pending' => $doctors->where('status', 'pending')->sortBy('updated_at'),
            'twice' => $doctors->countBy(fn ($doctor) => $doctor->number())->filter(fn ($accounts) => $accounts > 1),     // one BMDC number, more accounts
            'complaints' => Complaint::with('doctor.user', 'user')->where('status', 'open')
                ->whereRelation('doctor.user', 'demo_room', $admin->demo_room)->oldest('id')->get(),
            'decisions' => Decision::visibleTo($admin)->latest('id')->limit(12)->get(),
            'wrong' => collect(SystemCheck::for($admin))->whereStrict('ok', false)->pluck('name'),
        ]);
    }

    /** Every doctor with the numbers behind the score. ?status=verified and ?search=karim make the list shorter. */
    public function doctors(Request $request)
    {
        $doctors = Doctor::visibleTo($request->user())->get();
        $status = in_array($request->query('status'), Doctor::STATUSES, true) ? $request->query('status') : null;
        $search = $request->query('search');

        return view('admin.doctors', [
            'status' => $status,
            'search' => $search,
            'counts' => $doctors->countBy('status'),
            'rows' => $doctors
                ->filter(fn ($doctor) => (! $status || $doctor->status === $status) && (! $search || $doctor->matches($search)))
                ->sortBy(fn ($doctor) => $doctor->user->name)
                ->map(fn ($doctor) => (object) ['doctor' => $doctor, 'score' => DoctorScore::for($doctor), 'facts' => DoctorScore::facts($doctor)]),
        ]);
    }

    public function certificate(Request $request, Doctor $doctor)
    {
        $this->sameRoom($request, $doctor);

        return Certificate::show($doctor->certificate);
    }

    /** Verify, send back, suspend or bring back. */
    public function decide(Request $request, Doctor $doctor)
    {
        $this->sameRoom($request, $doctor);
        $data = $request->validate([
            'status' => ['required', 'in:verified,rejected,suspended'],
            'admin_note' => ['required_unless:status,verified', 'nullable', 'string', 'max:255'],
        ]);
        $action = $doctor->status === 'suspended' && $data['status'] === 'verified' ? 'returned' : $data['status'];

        $doctor->forceFill([
            'status' => $data['status'],
            'admin_note' => $data['admin_note'] ?? null,
        ])->save();

        return back()->with('done', Decision::log($action, $doctor->user->name, $doctor->admin_note)->inWords());
    }

    public function complaint(Request $request, Complaint $complaint)
    {
        $this->sameRoom($request, $complaint->doctor);
        $complaint->forceFill($request->validate(['status' => ['required', 'in:upheld,dismissed']]))->save();

        return back()->with('done', Decision::log($complaint->status, $complaint->doctor->user->name, $complaint->reason)->inWords());
    }

    private function sameRoom(Request $request, Doctor $doctor): void
    {
        abort_if($doctor->user->demo_room !== $request->user()->demo_room, 404);
    }
}
