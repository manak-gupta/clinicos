<x-layouts.app title="New appointment">
    <h1 class="mb-6 text-2xl font-bold tracking-tight">New appointment</h1>
    @if ($doctors->isEmpty())
        <p class="card text-sm text-slate-600">No active doctors yet.</p>
    @else
        <x-booking-form front-desk
            :doctors="$doctors" :doctor="$doctor" :date="$date" :slots="$slots"
            :picker-url="route('app.appointments.create')"
            :action="route('app.appointments.store')" />
    @endif
</x-layouts.app>
