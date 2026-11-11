{{--
    Status buttons for one appointment. Each button is shown only if AppointmentPolicy::updateStatus()
    allows that transition for the signed-in user, so the UI and the server enforce the same rules.
--}}
@props(['appointment'])
@php($transitions = [
    [\App\Enums\AppointmentStatus::Confirmed, 'Confirm'],
    [\App\Enums\AppointmentStatus::Completed, 'Done'],
    [\App\Enums\AppointmentStatus::NoShow, 'No-show'],
    [\App\Enums\AppointmentStatus::Cancelled, 'Cancel'],
])

<div class="flex flex-wrap items-center justify-end gap-1.5">
    @can('writeVisitNote', $appointment)
        <a href="{{ route('app.visit-notes.edit', $appointment) }}" class="rounded-md bg-brand-700 px-2.5 py-1 text-xs font-semibold text-white hover:bg-brand-800">
            {{ $appointment->visitNote ? 'Edit note' : 'Write note' }}
        </a>
    @endcan
    @foreach ($transitions as [$status, $label])
        @if (auth()->user()->can('updateStatus', [$appointment, $status]))
            <form method="POST" action="{{ route('app.appointments.status', $appointment) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="status" value="{{ $status->value }}">
                <button type="submit" @class([
                    'rounded-md border px-2.5 py-1 text-xs font-semibold',
                    'border-red-200 text-red-700 hover:bg-red-50' => $status === \App\Enums\AppointmentStatus::Cancelled,
                    'border-slate-300 text-slate-700 hover:bg-slate-100' => $status !== \App\Enums\AppointmentStatus::Cancelled,
                ])>{{ $label }}<span class="sr-only"> for {{ $appointment->patient->name }}</span></button>
            </form>
        @endif
    @endforeach
</div>
