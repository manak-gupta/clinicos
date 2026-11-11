<x-layouts.public title="ClinicOS: Clinic website, online booking and patient records" description="Multi-clinic software for small practices: a fast public website, online booking with WhatsApp reminders, and role-based patient records with privacy built in.">
    <section class="py-8 text-center">
        <p class="text-sm font-semibold uppercase tracking-wider text-brand-700">For dental, physio and family clinics</p>
        <h1 class="mx-auto mt-3 max-w-3xl text-4xl font-bold tracking-tight sm:text-5xl">Your clinic’s website, bookings and patient records in one place.</h1>
        <p class="mx-auto mt-5 max-w-2xl text-lg text-slate-700">Patients book online 24/7 and get WhatsApp reminders. Doctors see today’s list and write notes. The front desk runs the day without ever seeing clinical records.</p>
    </section>

    <section class="mt-10 grid gap-4 sm:grid-cols-3">
        @foreach ([
            ['Online booking', 'Real-time slots from each doctor’s schedule. Double-booking is impossible, even for two people clicking at once.'],
            ['Privacy by design', 'Clinical notes encrypted at rest, receptionists can’t see them, every record view is logged (DPDP Act).'],
            ['Fewer no-shows', 'Automatic WhatsApp and email reminders 24 hours before each appointment.'],
        ] as [$heading, $text])
            <div class="card">
                <h2 class="font-semibold">{{ $heading }}</h2>
                <p class="mt-2 text-sm text-slate-700">{{ $text }}</p>
            </div>
        @endforeach
    </section>

    <section class="mt-12" aria-labelledby="demo-clinics">
        <h2 id="demo-clinics" class="text-xl font-semibold">Demo clinics</h2>
        <p class="mt-1 text-sm text-slate-700">Each clinic is a separate tenant with its own site, doctors and patients.</p>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @forelse ($clinics as $clinic)
                <a href="{{ route('clinic.show', $clinic) }}" class="card block transition hover:border-brand-600">
                    <h3 class="font-semibold text-brand-800">{{ $clinic->name }}</h3>
                    <p class="mt-1 text-sm text-slate-700">{{ $clinic->city }} · {{ $clinic->doctors_count }} doctors</p>
                </a>
            @empty
                <p class="text-sm text-slate-700">No clinics yet. Run <code>php artisan db:seed</code>.</p>
            @endforelse
        </div>
        @if ($demo)
            <p class="mt-6 text-sm text-slate-700">Staff portal: <a href="{{ route('login') }}" class="font-medium text-brand-700 underline">sign in with a one-click demo account</a> (admin, doctor or receptionist).</p>
        @endif
    </section>
</x-layouts.public>
