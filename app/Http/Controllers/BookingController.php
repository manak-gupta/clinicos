<?php

namespace App\Http\Controllers;

use App\Actions\BookAppointment;
use App\Enums\AppointmentSource;
use App\Exceptions\SlotUnavailableException;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Services\SlotFinder;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\View\View;

/**
 * Public online booking. Works without JavaScript: choosing a doctor and date is a GET form
 * that reloads the page with that day's free slots.
 */
class BookingController extends Controller
{
    public function create(Request $request, Clinic $clinic, SlotFinder $slots): View
    {
        $doctors = Doctor::active()->with('schedules')->orderBy('name')->get();
        $doctor = $doctors->firstWhere('id', $request->integer('doctor')) ?? $doctors->first();
        $today = CarbonImmutable::now($clinic->timezone)->startOfDay();
        $lastDay = $today->addDays(config('clinicos.booking_window_days'));

        $date = rescue(fn () => CarbonImmutable::createFromFormat('Y-m-d', (string) $request->query('date'), $clinic->timezone)->startOfDay(), null, false);
        if ($date === null || $date->lessThan($today) || $date->greaterThan($lastDay)) {
            $date = $today;
        }

        return view('booking.create', [
            'clinic' => $clinic,
            'doctors' => $doctors,
            'doctor' => $doctor,
            'date' => $date,
            'minDate' => $today,
            'maxDate' => $lastDay,
            'slots' => $doctor ? $slots->forDay($doctor, $date) : collect(),
        ]);
    }

    public function store(StoreBookingRequest $request, Clinic $clinic, BookAppointment $book): RedirectResponse
    {
        $doctor = Doctor::findOrFail($request->integer('doctor_id'));
        $startsAt = CarbonImmutable::createFromFormat('Y-m-d H:i', $request->string('slot'), $clinic->timezone);

        // The date picker limits the window, but the form can be posted directly, so check here too.
        $lastBookableMoment = CarbonImmutable::now($clinic->timezone)->addDays(config('clinicos.booking_window_days'))->endOfDay();
        if ($startsAt->greaterThan($lastBookableMoment)) {
            return back()->withInput()->withErrors(['slot' => 'Online booking is open for the next '.config('clinicos.booking_window_days').' days. Please call the clinic for later dates.']);
        }

        try {
            $appointment = $book->handle($doctor, $startsAt, $request->safe()->only(['name', 'phone', 'email', 'reason']), AppointmentSource::Online);
        } catch (SlotUnavailableException $e) {
            return back()->withInput()->withErrors(['slot' => $e->getMessage()]);
        }

        return redirect()->to($this->manageUrl($clinic, $appointment))->with('status', 'Your appointment is booked.');
    }

    /**
     * The patient's confirmation page, reached through a signed link (no login needed).
     */
    public function show(Clinic $clinic, Appointment $appointment): View
    {
        $appointment->load('doctor', 'patient');

        return view('booking.show', [
            'clinic' => $clinic,
            'appointment' => $appointment,
            'cancelUrl' => $this->manageUrl($clinic, $appointment),
            'canCancel' => $appointment->status->isActive() && $appointment->starts_at->isFuture(),
        ]);
    }

    public function destroy(Clinic $clinic, Appointment $appointment): RedirectResponse
    {
        if ($appointment->status->isActive() && $appointment->starts_at->isFuture()) {
            $appointment->cancel();
        }

        return redirect()->to($this->manageUrl($clinic, $appointment))->with('status', 'Your appointment has been cancelled.');
    }

    private function manageUrl(Clinic $clinic, Appointment $appointment): string
    {
        return URL::temporarySignedRoute('booking.show', $appointment->starts_at->addDay(), [
            'clinic' => $clinic->slug,
            'appointment' => $appointment->id,
        ]);
    }
}
