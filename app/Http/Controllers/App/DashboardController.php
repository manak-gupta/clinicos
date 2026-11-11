<?php

namespace App\Http\Controllers\App;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Appointment;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Today at a glance. Doctors see their own patients; admins and the front desk see the clinic.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $timezone = $user->clinic->timezone;
        $today = CarbonImmutable::now($timezone)->startOfDay();

        $query = Appointment::query()
            ->with(['patient', 'doctor', 'visitNote:id,appointment_id'])
            ->when($user->role === Role::Doctor, fn ($q) => $q->whereRelation('doctor', 'user_id', $user->id));

        $todays = (clone $query)
            ->whereBetween('starts_at', [$today->utc(), $today->endOfDay()->utc()])
            ->orderBy('starts_at')
            ->get();

        return view('app.dashboard', [
            'user' => $user,
            'today' => $today,
            'appointments' => $todays,
            'stats' => [
                'today' => $todays->where('status', '!=', AppointmentStatus::Cancelled)->count(),
                'remaining' => $todays->filter(fn ($a) => $a->status->isActive() && $a->starts_at->isFuture())->count(),
                'week' => (clone $query)->active()->whereBetween('starts_at', [now(), now()->addDays(7)])->count(),
                'noShows30d' => (clone $query)->where('status', AppointmentStatus::NoShow)->where('starts_at', '>=', now()->subDays(30))->count(),
            ],
        ]);
    }
}
