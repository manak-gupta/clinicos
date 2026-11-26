<x-layouts.app title="Today">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Good {{ now($user->clinic->timezone)->hour < 12 ? 'morning' : (now($user->clinic->timezone)->hour < 17 ? 'afternoon' : 'evening') }}, {{ str_starts_with($user->name, 'Dr. ') ? 'Dr. '.\Illuminate\Support\Str::afterLast($user->name, ' ') : \Illuminate\Support\Str::before($user->name, ' ') }}</h1>
            <p class="mt-1 text-slate-700">{{ $today->format('l j F Y') }}{{ $user->role === \App\Enums\Role::Doctor ? ' · your appointments' : '' }}</p>
        </div>
        @can('create', \App\Models\Appointment::class)
            <a href="{{ route('app.appointments.create') }}" class="btn">New appointment</a>
        @endcan
    </div>

    <dl class="mt-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Today', $stats['today']],
            ['Still to come today', $stats['remaining']],
            ['Next 7 days', $stats['week']],
            ['No-shows (30 days)', $stats['noShows30d']],
        ] as [$label, $value])
            <div class="card">
                <dt class="text-sm text-slate-600">{{ $label }}</dt>
                <dd class="mt-1 text-3xl font-bold tracking-tight">{{ $value }}</dd>
            </div>
        @endforeach
    </dl>

    <h2 class="mb-3 mt-8 text-lg font-semibold">Today’s schedule</h2>
    <x-appointment-table :appointments="$appointments" :timezone="$user->clinic->timezone"
        :show-doctor="$user->role !== \App\Enums\Role::Doctor" empty="No appointments today." />
</x-layouts.app>
