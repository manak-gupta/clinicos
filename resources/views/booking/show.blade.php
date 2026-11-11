<x-layouts.public :clinic="$clinic" :title="'Your appointment | '.$clinic->name">
    <x-slot:head><meta name="robots" content="noindex"></x-slot:head>
    @php($local = $appointment->starts_at->setTimezone($clinic->timezone))

    <div class="mx-auto max-w-xl">
        @if (session('status'))
            <p role="status" class="mb-6 rounded-lg border border-brand-100 bg-brand-50 px-4 py-3 text-brand-900">{{ session('status') }}</p>
        @endif

        <div class="card">
            <div class="flex items-center justify-between gap-3">
                <h1 class="text-xl font-bold">Your appointment</h1>
                <x-status-badge :status="$appointment->status" />
            </div>
            <dl class="mt-5 grid grid-cols-[auto_1fr] gap-x-6 gap-y-3 text-sm">
                <dt class="text-slate-600">Patient</dt><dd class="font-medium">{{ $appointment->patient->name }}</dd>
                <dt class="text-slate-600">Doctor</dt><dd class="font-medium">{{ $appointment->doctor->name }}</dd>
                <dt class="text-slate-600">When</dt><dd class="font-medium">{{ $local->format('l j F Y, g:i A') }}</dd>
                <dt class="text-slate-600">Where</dt><dd>{{ $clinic->address }}, {{ $clinic->city }}</dd>
            </dl>
            <p class="mt-5 text-sm text-slate-700">A confirmation was sent to {{ $appointment->patient->display_phone }} on WhatsApp. You’ll get a reminder the day before. Please arrive 10 minutes early.</p>

            @if ($canCancel)
                <form method="POST" action="{{ $cancelUrl }}" class="mt-6 border-t border-slate-200 pt-5">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-secondary text-red-700">Cancel this appointment</button>
                </form>
            @endif
        </div>
    </div>
</x-layouts.public>
