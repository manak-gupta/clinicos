<?php

namespace Database\Seeders;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\AccessLog;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use App\Models\VisitNote;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Two demo clinics with staff for every role, patients, three weeks of appointments and visit notes.
 * Every person, phone number and note here is fictional (DPDP Act: no real patient data in demos).
 * Seeded with a fixed random seed so screenshots and demos look the same on every machine.
 */
class DemoSeeder extends Seeder
{
    /**
     * @var array<string, list<array{0: string, 1: string, 2: string}>> specialty => [notes, diagnosis, prescription]
     */
    private const array NOTES = [
        'dental' => [
            ['Pain on cold in upper left molar. Small occlusal caries on 26. Composite restoration done.', 'Dental caries (26)', 'Sensodyne toothpaste; review in 6 months'],
            ['Routine check-up. Mild plaque and calculus. Scaling and polishing done.', 'Gingivitis, mild', 'Chlorhexidine mouthwash 0.12% twice daily, 7 days'],
            ['Braces review. Wire changed to 0.016 NiTi. Patient reports mild soreness.', 'Malocclusion, Class II (under treatment)', 'Paracetamol 500 mg if needed; soft diet 2 days'],
            ['Swelling near lower right wisdom tooth. Pericoronitis around 48.', 'Pericoronitis (48)', 'Amoxicillin 500 mg TDS, 5 days; warm saline rinses'],
            ['Sensitivity while brushing. Cervical abrasion on premolars, desensitising agent applied.', 'Dentine hypersensitivity', 'Potassium nitrate toothpaste; soft brush'],
        ],
        'physio' => [
            ['Lower back pain for 2 weeks after lifting. No radiating pain. Core activation and McKenzie extensions taught.', 'Mechanical low back pain', 'Home exercises twice daily; hot pack 15 min'],
            ['Right shoulder stiff, limited abduction to 110°. Mobilisation grade II-III done.', 'Adhesive capsulitis, right shoulder', 'Pendulum and wall-climb exercises, 3 sets daily'],
            ['Neck pain from desk work. Forward head posture. Chin tucks and upper trap stretch taught.', 'Cervical strain, postural', 'Ergonomic advice; exercises every 2 hours of work'],
            ['Post-op ACL rehab week 6. ROM 0-120°. Started closed-chain strengthening.', 'Post ACL reconstruction (left)', 'Mini squats, step-ups, cycling 10 min'],
        ],
    ];

    /** @var array<string, list<string>> */
    private const array REASONS = [
        'dental' => ['Toothache', 'Routine check-up', 'Braces review', 'Cleaning', 'Sensitivity', 'Wisdom tooth pain', 'Follow-up'],
        'physio' => ['Back pain', 'Neck pain', 'Shoulder stiffness', 'Knee rehab', 'Sports injury', 'Follow-up'],
    ];

    public function run(): void
    {
        fake()->seed(2026);
        fake('en_IN')->seed(2026);
        mt_srand(2026);

        $sunrise = $this->clinic([
            'name' => 'Sunrise Dental Clinic',
            'slug' => 'sunrise-dental',
            'specialty_type' => 'Dentist',
            'tagline' => 'Gentle family dentistry and braces in Mohali',
            'phone' => '+91 172 400 1234',
            'email' => 'hello@sunrise-dental.example',
            'address' => 'SCO 45, Phase 7',
            'city' => 'Mohali',
            'about' => 'Sunrise Dental Clinic has looked after families in Mohali since 2012. We offer check-ups, fillings, root canal treatment, braces and clear aligners, with same-week appointments and reminders on WhatsApp so you never miss a visit.',
        ], staff: [
            [Role::Admin, 'Anjali Mehra', 'admin@sunrise-dental.example'],
            [Role::Receptionist, 'Pooja Sharma', 'frontdesk@sunrise-dental.example'],
        ], doctors: [
            ['Dr. Rohan Kapoor', 'Orthodontist', 'BDS, MDS (Orthodontics)', 'Braces and clear aligners for teens and adults. 12 years of practice.', 'rohan@sunrise-dental.example', 20],
            ['Dr. Simran Kaur', 'General Dentist', 'BDS', 'Check-ups, fillings and painless root canal treatment. Great with nervous patients and kids.', 'simran@sunrise-dental.example', 20],
        ]);

        $citycare = $this->clinic([
            'name' => 'CityCare Physiotherapy',
            'slug' => 'citycare-physio',
            'specialty_type' => 'Physiotherapy',
            'tagline' => 'Back, neck and sports injury rehab in Chandigarh',
            'phone' => '+91 172 500 5678',
            'email' => 'care@citycare-physio.example',
            'address' => 'SCO 112, Sector 35-C',
            'city' => 'Chandigarh',
            'about' => 'CityCare treats back and neck pain, sports injuries and post-surgery rehabilitation with hands-on therapy and home exercise plans that fit around work.',
        ], staff: [
            [Role::Admin, 'Vikram Sethi', 'admin@citycare-physio.example'],
            [Role::Receptionist, 'Neha Gill', 'frontdesk@citycare-physio.example'],
        ], doctors: [
            ['Dr. Arjun Bedi', 'Physiotherapist', 'BPT, MPT (Sports)', 'Sports injuries and post-operative knee and shoulder rehab.', 'arjun@citycare-physio.example', 30],
        ]);

        $this->fillDiary($sunrise, 'dental', patients: 150);
        $this->fillDiary($citycare, 'physio', patients: 60);
    }

    /**
     * @param  array<string, string>  $attributes
     * @param  list<array{0: Role, 1: string, 2: string}>  $staff
     * @param  list<array{0: string, 1: string, 2: string, 3: string, 4: string, 5: int}>  $doctors
     */
    private function clinic(array $attributes, array $staff, array $doctors): Clinic
    {
        $clinic = Clinic::create($attributes);

        // Doctors first, so the demo "Sign in as Doctor" (lowest id) gets the first, busiest doctor.
        foreach ($doctors as [$name, $specialty, $qualification, $bio, $email, $slotMinutes]) {
            $user = User::factory()->for($clinic)->withRole(Role::Doctor)->create(['name' => $name, 'email' => $email]);
            Doctor::factory()->for($clinic)->for($user)->withStandardHours()->create([
                'name' => $name,
                'specialty' => $specialty,
                'qualification' => $qualification,
                'bio' => $bio,
                'slot_minutes' => $slotMinutes,
            ]);
        }

        foreach ($staff as [$role, $name, $email]) {
            User::factory()->for($clinic)->withRole($role)->create(['name' => $name, 'email' => $email]);
        }

        return $clinic;
    }

    /**
     * Two weeks of history and one week ahead for every doctor, with realistic outcomes:
     * past visits mostly completed (with notes), some no-shows and cancellations.
     */
    private function fillDiary(Clinic $clinic, string $kind, int $patients): void
    {
        $patientPool = Patient::factory()->count($patients)->for($clinic)->sequence(
            fn () => ['name' => fake('en_IN')->name(), 'email' => fake()->boolean(60) ? fake()->unique()->safeEmail() : null],
        )->create();

        $now = CarbonImmutable::now($clinic->timezone);
        $seen = [];

        foreach ($clinic->doctors()->with('schedules')->get() as $doctor) {
            for ($day = $now->subDays(14)->startOfDay(); $day->lte($now->addDays(7)); $day = $day->addDay()) {
                foreach ($this->slotsFor($doctor, $day) as $startsAt) {
                    // Busier today and in the past few days, quieter further out.
                    $chance = $startsAt->isSameDay($now) ? 70 : ($startsAt->isPast() ? 55 : 35);
                    if (mt_rand(1, 100) > $chance) {
                        continue;
                    }
                    // At most one visit per patient per day.
                    $patient = $patientPool->reject(fn (Patient $p): bool => isset($seen[$p->id.'|'.$startsAt->toDateString()]))->random();
                    $seen[$patient->id.'|'.$startsAt->toDateString()] = true;
                    $this->book($clinic, $doctor, $patient, $startsAt, $kind);
                }
            }
        }

        $this->logSomeAccess($clinic);
    }

    /**
     * @return Collection<int, CarbonImmutable>
     */
    private function slotsFor(Doctor $doctor, CarbonImmutable $day): Collection
    {
        return $doctor->schedules
            ->where('weekday', $day->dayOfWeek)
            ->flatMap(function ($schedule) use ($day, $doctor): array {
                $slots = [];
                $start = $day->setTimeFromTimeString($schedule->starts_at);
                $end = $day->setTimeFromTimeString($schedule->ends_at);
                for ($t = $start; $t->addMinutes($doctor->slot_minutes)->lte($end); $t = $t->addMinutes($doctor->slot_minutes)) {
                    $slots[] = $t;
                }

                return $slots;
            })
            ->values();
    }

    private function book(Clinic $clinic, Doctor $doctor, Patient $patient, CarbonImmutable $startsAt, string $kind): void
    {
        $roll = mt_rand(1, 100);
        $status = match (true) {
            $startsAt->isFuture() => $roll <= 60 ? AppointmentStatus::Confirmed : AppointmentStatus::Booked,
            $roll <= 80 => AppointmentStatus::Completed,
            $roll <= 90 => AppointmentStatus::NoShow,
            default => AppointmentStatus::Cancelled,
        };

        $appointment = Appointment::factory()->for($clinic)->for($doctor)->for($patient)->create([
            'starts_at' => $startsAt->utc(),
            'ends_at' => $startsAt->addMinutes($doctor->slot_minutes)->utc(),
            'status' => $status,
            'source' => mt_rand(1, 100) <= 65 ? AppointmentSource::Online : AppointmentSource::FrontDesk,
            'reason' => fake()->randomElement(self::REASONS[$kind]),
            'cancelled_at' => $status === AppointmentStatus::Cancelled ? $startsAt->subDay()->utc() : null,
            'reminder_sent_at' => $startsAt->isPast() ? $startsAt->subDay()->utc() : null,
        ]);

        if ($status === AppointmentStatus::Completed) {
            [$notes, $diagnosis, $prescription] = fake()->randomElement(self::NOTES[$kind]);
            VisitNote::factory()->for($appointment)->create([
                'clinic_id' => $clinic->id,
                'patient_id' => $patient->id,
                'doctor_id' => $doctor->id,
                'notes' => $notes,
                'diagnosis' => $diagnosis,
                'prescription' => $prescription,
            ]);
        }
    }

    /**
     * A few past record views so the admin's access log isn't empty on first visit.
     */
    private function logSomeAccess(Clinic $clinic): void
    {
        $viewers = $clinic->users()->whereIn('role', [Role::Admin, Role::Doctor])->get();
        $patients = Patient::where('clinic_id', $clinic->id)->has('visitNotes')->inRandomOrder()->limit(6)->get();

        foreach ($patients as $i => $patient) {
            AccessLog::factory()->create([
                'clinic_id' => $clinic->id,
                'user_id' => $viewers->random()->id,
                'action' => 'viewed_clinical_record',
                'subject_type' => Patient::class,
                'subject_id' => $patient->id,
                'ip_address' => '203.0.113.'.(10 + $i),
                'created_at' => now()->subHours(($i + 1) * 7),
            ]);
        }
    }
}
