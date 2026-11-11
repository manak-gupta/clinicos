<?php

namespace App\Http\Controllers\App;

use App\Enums\AppointmentStatus;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Moves an appointment through its lifecycle: confirm, complete, no-show, cancel.
 * Who may set which status is decided by AppointmentPolicy::updateStatus().
 */
class AppointmentStatusController extends Controller
{
    public function __invoke(Request $request, Appointment $appointment): RedirectResponse
    {
        $to = AppointmentStatus::from($request->validate([
            'status' => ['required', Rule::enum(AppointmentStatus::class)->except([AppointmentStatus::Booked])],
        ])['status']);

        Gate::authorize('updateStatus', [$appointment, $to]);

        if ($to === AppointmentStatus::Cancelled) {
            $appointment->cancel();
        } else {
            $appointment->forceFill(['status' => $to])->save();
        }

        return back()->with('status', "Appointment marked as {$to->label()}.");
    }
}
