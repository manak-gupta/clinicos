<?php

namespace App\Http\Controllers\App;

use App\Actions\BookAppointment;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Exceptions\SlotUnavailableException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\SlotFinder;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    /**
     * One day's appointments, filterable by doctor and status.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Appointment::class);
        $user = $request->user();
        $timezone = $user->clinic->timezone;

        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'doctor' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(AppointmentStatus::class)],
        ]);
        $date = isset($filters['date']) ? CarbonImmutable::createFromFormat('Y-m-d', $filters['date'], $timezone)->startOfDay() : CarbonImmutable::now($timezone)->startOfDay();
        $doctorId = $user->role === Role::Doctor ? $user->doctor?->id : ($filters['doctor'] ?? null);

        return view('app.appointments.index', [
            'date' => $date,
            'doctors' => Doctor::orderBy('name')->get(),
            'selectedDoctor' => $doctorId,
            'selectedStatus' => $filters['status'] ?? null,
            'appointments' => Appointment::query()
                ->with(['patient', 'doctor', 'visitNote:id,appointment_id'])
                ->whereBetween('starts_at', [$date->utc(), $date->endOfDay()->utc()])
                ->when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
                ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
                ->orderBy('starts_at')
                ->get(),
        ]);
    }

    /**
     * Front-desk booking (phone call or walk-in).
     */
    public function create(Request $request, SlotFinder $slots): View
    {
        Gate::authorize('create', Appointment::class);
        $timezone = $request->user()->clinic->timezone;
        $doctors = Doctor::active()->with('schedules')->orderBy('name')->get();
        $doctor = $doctors->firstWhere('id', $request->integer('doctor')) ?? $doctors->first();
        $date = rescue(fn () => CarbonImmutable::createFromFormat('Y-m-d', (string) $request->query('date'), $timezone)->startOfDay(), null, false)
            ?? CarbonImmutable::now($timezone)->startOfDay();

        return view('app.appointments.create', [
            'doctors' => $doctors,
            'doctor' => $doctor,
            'date' => $date,
            'slots' => $doctor ? $slots->forDay($doctor, $date) : collect(),
        ]);
    }

    public function store(StoreBookingRequest $request, BookAppointment $book): RedirectResponse
    {
        Gate::authorize('create', Appointment::class);
        $doctor = Doctor::findOrFail($request->integer('doctor_id'));
        $startsAt = CarbonImmutable::createFromFormat('Y-m-d H:i', $request->string('slot'), $request->user()->clinic->timezone);

        try {
            $appointment = $book->handle($doctor, $startsAt, $request->safe()->only(['name', 'phone', 'email', 'reason']), AppointmentSource::FrontDesk);
        } catch (SlotUnavailableException $e) {
            return back()->withInput()->withErrors(['slot' => $e->getMessage()]);
        }

        return redirect()
            ->route('app.appointments.index', ['date' => $startsAt->format('Y-m-d')])
            ->with('status', "Booked {$appointment->patient->name} with {$doctor->name} at {$startsAt->format('g:i A')}.");
    }
}
