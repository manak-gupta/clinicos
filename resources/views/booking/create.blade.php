<x-layouts.public :clinic="$clinic" :title="'Book an appointment | '.$clinic->name" :description="'Choose a doctor and time at '.$clinic->name.'. Instant confirmation on WhatsApp.'">
    <h1 class="mb-6 text-2xl font-bold tracking-tight">Book an appointment</h1>

    @if ($doctors->isEmpty())
        <p class="card">Online booking isn’t available right now. Please call {{ $clinic->phone }}.</p>
    @else
        <x-booking-form
            :doctors="$doctors" :doctor="$doctor" :date="$date" :slots="$slots"
            :min-date="$minDate" :max-date="$maxDate"
            :picker-url="route('booking.create', $clinic)"
            :action="route('booking.store', $clinic)" />
    @endif
</x-layouts.public>
