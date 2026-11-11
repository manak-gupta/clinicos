<x-layouts.app title="Appointments">
    @php($isDoctor = auth()->user()->role === \App\Enums\Role::Doctor)
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight">Appointments</h1>
        @can('create', \App\Models\Appointment::class)
            <a href="{{ route('app.appointments.create', ['date' => $date->format('Y-m-d')]) }}" class="btn">New appointment</a>
        @endcan
    </div>

    <form method="GET" class="card mt-6 flex flex-wrap items-end gap-4">
        <div>
            <label for="date" class="label">Date</label>
            <input id="date" type="date" name="date" value="{{ $date->format('Y-m-d') }}" class="input">
        </div>
        @unless ($isDoctor)
            <div>
                <label for="doctor" class="label">Doctor</label>
                <select id="doctor" name="doctor" class="input">
                    <option value="">All doctors</option>
                    @foreach ($doctors as $doctor)
                        <option value="{{ $doctor->id }}" @selected((int) $selectedDoctor === $doctor->id)>{{ $doctor->name }}</option>
                    @endforeach
                </select>
            </div>
        @endunless
        <div>
            <label for="status" class="label">Status</label>
            <select id="status" name="status" class="input">
                <option value="">Any status</option>
                @foreach (\App\Enums\AppointmentStatus::cases() as $status)
                    <option value="{{ $status->value }}" @selected($selectedStatus === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn-secondary">Filter</button>
        <nav class="ml-auto flex gap-2 text-sm" aria-label="Day">
            <a class="btn-secondary" href="{{ route('app.appointments.index', array_filter(['date' => $date->subDay()->format('Y-m-d'), 'doctor' => $isDoctor ? null : $selectedDoctor, 'status' => $selectedStatus])) }}">← Previous day</a>
            <a class="btn-secondary" href="{{ route('app.appointments.index', array_filter(['date' => $date->addDay()->format('Y-m-d'), 'doctor' => $isDoctor ? null : $selectedDoctor, 'status' => $selectedStatus])) }}">Next day →</a>
        </nav>
    </form>

    <h2 class="mb-3 mt-8 text-lg font-semibold">{{ $date->format('l j F Y') }} <span class="font-normal text-slate-600">· {{ $appointments->count() }} {{ \Illuminate\Support\Str::plural('appointment', $appointments->count()) }}</span></h2>
    <x-appointment-table :appointments="$appointments" :timezone="auth()->user()->clinic->timezone"
        :show-doctor="! $isDoctor" empty="No appointments match these filters." />
</x-layouts.app>
