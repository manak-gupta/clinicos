<x-layouts.app title="Visit note">
    @php($local = $appointment->starts_at->setTimezone(auth()->user()->clinic->timezone))
    <div class="mx-auto max-w-2xl">
        <h1 class="text-2xl font-bold tracking-tight">Visit note</h1>
        <p class="mt-1 text-slate-700">{{ $appointment->patient->name }} · {{ $local->format('l j F Y, g:i A') }}@if ($appointment->reason) · “{{ $appointment->reason }}”@endif</p>

        <form method="POST" action="{{ route('app.visit-notes.update', $appointment) }}" class="card mt-6 flex flex-col gap-5">
            @csrf
            @method('PUT')
            <div>
                <label for="notes" class="label">Notes</label>
                <textarea id="notes" name="notes" rows="7" required maxlength="5000" class="input">{{ old('notes', $note->notes) }}</textarea>
                @error('notes') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="diagnosis" class="label">Diagnosis <span class="font-normal text-slate-600">(optional)</span></label>
                <input id="diagnosis" name="diagnosis" value="{{ old('diagnosis', $note->diagnosis) }}" maxlength="500" class="input">
                @error('diagnosis') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="prescription" class="label">Prescription <span class="font-normal text-slate-600">(optional)</span></label>
                <textarea id="prescription" name="prescription" rows="4" maxlength="2000" class="input">{{ old('prescription', $note->prescription) }}</textarea>
                @error('prescription') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <p class="text-xs text-slate-600">Stored encrypted. Saving marks the appointment as completed.</p>
            <div class="flex gap-3">
                <button type="submit" class="btn">Save note</button>
                <a href="{{ route('app.patients.show', $appointment->patient) }}" class="btn-secondary">Cancel</a>
            </div>
        </form>
    </div>
</x-layouts.app>
