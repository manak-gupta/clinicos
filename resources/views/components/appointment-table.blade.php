@props(['appointments', 'timezone', 'showDoctor' => true, 'empty' => 'No appointments.'])

@if ($appointments->isEmpty())
    <p class="card text-sm text-slate-600">{{ $empty }}</p>
@else
    <div class="card overflow-x-auto p-0">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                <tr>
                    <th scope="col" class="px-4 py-3">Time</th>
                    <th scope="col" class="px-4 py-3">Patient</th>
                    @if ($showDoctor) <th scope="col" class="px-4 py-3">Doctor</th> @endif
                    <th scope="col" class="px-4 py-3">Status</th>
                    <th scope="col" class="px-4 py-3 text-right">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($appointments as $appointment)
                    <tr class="align-top">
                        <td class="whitespace-nowrap px-4 py-3 font-medium">{{ $appointment->starts_at->setTimezone($timezone)->format('g:i A') }}</td>
                        <td class="px-4 py-3">
                            <a href="{{ route('app.patients.show', $appointment->patient) }}" class="font-medium text-brand-800 hover:underline">{{ $appointment->patient->name }}</a>
                            <span class="block text-xs text-slate-600">{{ $appointment->patient->display_phone }}@if ($appointment->reason) · {{ \Illuminate\Support\Str::limit($appointment->reason, 40) }}@endif</span>
                        </td>
                        @if ($showDoctor) <td class="px-4 py-3 text-slate-700">{{ $appointment->doctor->name }}</td> @endif
                        <td class="px-4 py-3">
                            <x-status-badge :status="$appointment->status" />
                            <span class="mt-1 block text-xs text-slate-600">{{ $appointment->source->label() }}</span>
                        </td>
                        <td class="px-4 py-3"><x-appointment-actions :appointment="$appointment" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
