<?php

namespace App\Http\Controllers;

use App\Models\Checkup;
use App\Models\Doctor;
use App\Support\Certificate;
use App\Support\DoctorScore;
use App\Support\Report;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** The doctor's side: send papers, read a report, answer. */
class DeskController extends Controller
{
    public function index(Request $request)
    {
        $doctor = $request->user()->doctor?->load('checkups.person', 'complaints');
        $open = collect($doctor?->checkups)->filter(fn ($checkup) => $checkup->isOpen());

        return view('desk.index', [
            'doctor' => $doctor,
            'score' => $doctor ? DoctorScore::for($doctor) : null,
            'waiting' => $open->whereNull('answered_at')->sortBy('created_at'),
            'answered' => $open->whereNotNull('answered_at')->sortByDesc('answered_at'),
        ]);
    }

    /** New or corrected papers always go back to the admin for a check. */
    public function papers(Request $request)
    {
        $doctor = $request->user()->doctor ?? new Doctor;
        abort_if($doctor->status === 'suspended', 403);

        $data = $request->validate([
            'bmdc_no' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9 \-]+$/'],
            'specialty' => ['required', Rule::in(Doctor::SPECIALTIES)],
            'hospital' => ['required', 'string', 'max:120'],
            'district' => ['required', 'string', 'max:40'],
            'certificate' => [$doctor->certificate ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=5000,max_height=5000'],
        ]);

        if ($request->hasFile('certificate')) {
            $data['certificate'] = Certificate::keep($request->file('certificate'));
            Certificate::remove($doctor->certificate);
        } else {
            unset($data['certificate']);
        }

        try {
            $doctor->fill($data)->forceFill([
                'user_id' => $request->user()->id, 'status' => 'pending', 'admin_note' => null,
            ])->save();
        } catch (UniqueConstraintViolationException) {       // the same form came twice at the same moment, the first one counts
            Certificate::remove($data['certificate'] ?? null);
        }

        return redirect()->route('desk')->with('done', __('Sent. An admin checks the papers next.'));
    }

    public function show(Request $request, Checkup $checkup)
    {
        $this->mine($request, $checkup);

        if ($checkup->status === 'sent') {
            $checkup->update(['status' => 'seen', 'seen_at' => now()]);
        }

        return view('desk.show', ['checkup' => $checkup, 'report' => Report::for($checkup->person)]);
    }

    public function answer(Request $request, Checkup $checkup)
    {
        $this->mine($request, $checkup);

        $data = $request->validate([
            'advice' => ['required', 'string', 'min:5', 'max:2000'],
            'next_visit' => ['nullable', 'date', 'after:today', 'before:+2 years'],
        ]);

        $checkup->update([...$data, 'status' => 'answered', 'answered_at' => $checkup->answered_at ?? now()]);

        return redirect()->route('desk')->with('done', __('Answer sent'));
    }

    /** Only this doctor, only while checked by the admin, only while the check-up is open. */
    private function mine(Request $request, Checkup $checkup): void
    {
        $doctor = $request->user()->doctor;

        abort_unless($doctor && $doctor->status === 'verified' && $checkup->doctor_id === $doctor->id && $checkup->isOpen(), 404);
    }
}
