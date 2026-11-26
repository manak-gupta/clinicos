<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Patient::class);
        $search = trim((string) $request->query('q'));
        // Escape LIKE wildcards so "%" or "_" in the search box are matched literally.
        $like = '%'.addcslashes($search, '%_\\').'%';
        // Phones are stored as +919876543210, so "98765 43210" should still find them.
        $digits = preg_replace('/\D/', '', $search);

        return view('app.patients.index', [
            'search' => $search,
            'patients' => Patient::query()
                ->withCount('appointments')
                // whereLike is case-insensitive on every database (ILIKE on PostgreSQL, where LIKE is not).
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->whereLike('name', $like)
                    ->orWhereLike('phone', $like)
                    ->when(strlen($digits) >= 4, fn ($w) => $w->orWhereLike('phone', '%'.$digits.'%'))))
                ->orderBy('name')
                ->paginate(20)
                ->withQueryString(),
        ]);
    }

    /**
     * Receptionists see contact details and appointments. Clinical notes are loaded only for
     * roles allowed to see them (not just hidden in the template), and each such view is
     * written to the access log.
     */
    public function show(Request $request, Patient $patient): View
    {
        Gate::authorize('view', $patient);
        $canSeeClinical = $request->user()->can('viewClinicalRecords', $patient);

        $patient->load(['appointments' => fn ($q) => $q->with('doctor')->latest('starts_at')]);
        $notes = collect();
        if ($canSeeClinical) {
            $notes = $patient->visitNotes()
                ->with(['doctor', 'appointment.doctor'])
                ->orderByDesc(Appointment::select('starts_at')->whereColumn('appointments.id', 'visit_notes.appointment_id'))
                ->get();
            AccessLog::create([
                'user_id' => $request->user()->id,
                'action' => 'viewed_clinical_record',
                'subject_type' => Patient::class,
                'subject_id' => $patient->id,
                'ip_address' => $request->ip(),
            ]);
        }

        return view('app.patients.show', [
            'patient' => $patient,
            'notes' => $notes,
            'canSeeClinical' => $canSeeClinical,
        ]);
    }
}
