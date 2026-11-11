<?php

namespace App\Http\Controllers\App;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\VisitNote;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * The treating doctor's clinical note for a visit (stored encrypted, see VisitNote).
 */
class VisitNoteController extends Controller
{
    public function edit(Appointment $appointment): View
    {
        Gate::authorize('writeVisitNote', $appointment);

        return view('app.visit-notes.edit', [
            'appointment' => $appointment->load('patient', 'doctor'),
            'note' => $appointment->visitNote ?? new VisitNote,
        ]);
    }

    public function update(Request $request, Appointment $appointment): RedirectResponse
    {
        Gate::authorize('writeVisitNote', $appointment);

        $data = $request->validate([
            'notes' => ['required', 'string', 'max:5000'],
            'diagnosis' => ['nullable', 'string', 'max:500'],
            'prescription' => ['nullable', 'string', 'max:2000'],
        ]);

        DB::transaction(function () use ($appointment, $data): void {
            $note = $appointment->visitNote ?? new VisitNote;
            $note->fill($data)->forceFill([
                'clinic_id' => $appointment->clinic_id,
                'appointment_id' => $appointment->id,
                'patient_id' => $appointment->patient_id,
                'doctor_id' => $appointment->doctor_id,
            ])->save();

            if ($appointment->status->isActive()) {
                $appointment->forceFill(['status' => AppointmentStatus::Completed])->save();
            }
        });

        return redirect()->route('app.patients.show', $appointment->patient_id)->with('status', 'Visit note saved.');
    }
}
