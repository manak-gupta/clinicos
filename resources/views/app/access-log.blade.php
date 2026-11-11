<x-layouts.app title="Access log">
    @php($timezone = auth()->user()->clinic->timezone)
    <h1 class="text-2xl font-bold tracking-tight">Access log</h1>
    <p class="mt-1 max-w-2xl text-slate-700">Every time someone opens a patient’s clinical notes it is recorded here, so the clinic can show who saw what and when (DPDP Act accountability). Showing the latest 200 entries.</p>

    @if ($logs->isEmpty())
        <p class="card mt-6 text-sm text-slate-600">No access recorded yet.</p>
    @else
        <div class="card mt-6 overflow-x-auto p-0">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3">When</th>
                        <th scope="col" class="px-4 py-3">Staff member</th>
                        <th scope="col" class="px-4 py-3">Action</th>
                        <th scope="col" class="px-4 py-3">Patient</th>
                        <th scope="col" class="px-4 py-3">IP address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3">{{ $log->created_at->setTimezone($timezone)->format('j M Y, g:i:s A') }}</td>
                            <td class="px-4 py-3">{{ $log->user?->name ?? 'Deleted user' }} <span class="text-xs text-slate-600">({{ $log->user?->role->label() }})</span></td>
                            <td class="px-4 py-3">{{ \Illuminate\Support\Str::headline($log->action) }}</td>
                            <td class="px-4 py-3">
                                @if ($log->subject_type === \App\Models\Patient::class && $patients->has($log->subject_id))
                                    <a href="{{ route('app.patients.show', $log->subject_id) }}" class="text-brand-800 hover:underline">{{ $patients[$log->subject_id] }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="px-4 py-3 font-mono text-xs text-slate-700">{{ $log->ip_address }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>
