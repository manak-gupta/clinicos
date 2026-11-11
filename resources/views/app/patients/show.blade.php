<x-layouts.app :title="$patient->name">
    @php($timezone = auth()->user()->clinic->timezone)
    <a href="{{ route('app.patients.index') }}" class="text-sm font-medium text-brand-700 hover:underline">← All patients</a>

    <div class="mt-3 grid gap-6 lg:grid-cols-[320px_1fr]">
        <aside class="card self-start">
            <h1 class="text-xl font-bold">{{ $patient->name }}</h1>
            <dl class="mt-4 grid grid-cols-[auto_1fr] gap-x-4 gap-y-2 text-sm">
                <dt class="text-slate-600">Phone</dt><dd>{{ $patient->display_phone }}</dd>
                <dt class="text-slate-600">Email</dt><dd class="break-all">{{ $patient->email ?? '—' }}</dd>
                @if ($patient->date_of_birth)
                    <dt class="text-slate-600">Born</dt><dd>{{ $patient->date_of_birth->format('j M Y') }}</dd>
                @endif
                <dt class="text-slate-600">Consent</dt>
                <dd>{{ $patient->consent_given_at ? $patient->consent_given_at->setTimezone($timezone)->format('j M Y').' (v'.$patient->consent_version.')' : 'Not recorded' }}</dd>
            </dl>
        </aside>

        <div class="flex flex-col gap-6">
            <section aria-labelledby="clinical">
                <h2 id="clinical" class="mb-3 text-lg font-semibold">Clinical notes</h2>
                @if (! $canSeeClinical)
                    <p class="card flex items-center gap-2 text-sm text-slate-700">
                        <svg aria-hidden="true" class="size-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 1a4.5 4.5 0 0 0-4.5 4.5V9H5a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2h-.5V5.5A4.5 4.5 0 0 0 10 1Zm3 8V5.5a3 3 0 1 0-6 0V9h6Z" clip-rule="evenodd"/></svg>
                        Clinical notes are visible only to doctors and clinic admins.
                    </p>
                @elseif ($notes->isEmpty())
                    <p class="card text-sm text-slate-600">No visit notes yet.</p>
                @else
                    <p class="mb-3 text-xs text-slate-600">Your access to this record has been logged.</p>
                    <div class="flex flex-col gap-3">
                        @foreach ($notes as $note)
                            <article class="card">
                                <header class="flex flex-wrap items-baseline justify-between gap-2">
                                    <h3 class="font-semibold">{{ $note->appointment->starts_at->setTimezone($timezone)->format('j M Y') }} · {{ $note->doctor->name }}</h3>
                                    @can('writeVisitNote', $note->appointment)
                                        <a href="{{ route('app.visit-notes.edit', $note->appointment) }}" class="text-sm font-medium text-brand-700 hover:underline">Edit</a>
                                    @endcan
                                </header>
                                @if ($note->diagnosis)
                                    <p class="mt-2 text-sm"><span class="font-medium">Diagnosis:</span> {{ $note->diagnosis }}</p>
                                @endif
                                <p class="mt-2 whitespace-pre-line text-sm text-slate-800">{{ $note->notes }}</p>
                                @if ($note->prescription)
                                    <p class="mt-2 whitespace-pre-line rounded-lg bg-slate-50 p-3 text-sm"><span class="font-medium">Rx:</span> {{ $note->prescription }}</p>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </section>

            <section aria-labelledby="history">
                <h2 id="history" class="mb-3 text-lg font-semibold">Appointments</h2>
                @if ($patient->appointments->isEmpty())
                    <p class="card text-sm text-slate-600">No appointments.</p>
                @else
                    <ul class="card divide-y divide-slate-100 p-0 text-sm">
                        @foreach ($patient->appointments as $appointment)
                            <li class="flex flex-wrap items-center justify-between gap-2 px-4 py-3">
                                <span><span class="font-medium">{{ $appointment->starts_at->setTimezone($timezone)->format('D j M Y, g:i A') }}</span> · {{ $appointment->doctor->name }}</span>
                                <x-status-badge :status="$appointment->status" />
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>
</x-layouts.app>
