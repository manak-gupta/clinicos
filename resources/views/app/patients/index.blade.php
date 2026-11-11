<x-layouts.app title="Patients">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="text-2xl font-bold tracking-tight">Patients</h1>
        <form method="GET" role="search" class="flex gap-2">
            <label for="q" class="sr-only">Search by name or phone</label>
            <input id="q" type="search" name="q" value="{{ $search }}" placeholder="Name or phone" class="input w-64">
            <button type="submit" class="btn-secondary">Search</button>
        </form>
    </div>

    @if ($patients->isEmpty())
        <p class="card mt-6 text-sm text-slate-600">{{ $search !== '' ? 'No patients match “'.$search.'”.' : 'No patients yet.' }}</p>
    @else
        <div class="card mt-6 overflow-x-auto p-0">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                    <tr>
                        <th scope="col" class="px-4 py-3">Name</th>
                        <th scope="col" class="px-4 py-3">Phone</th>
                        <th scope="col" class="px-4 py-3">Email</th>
                        <th scope="col" class="px-4 py-3 text-right">Visits</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($patients as $patient)
                        <tr>
                            <td class="px-4 py-3"><a href="{{ route('app.patients.show', $patient) }}" class="font-medium text-brand-800 hover:underline">{{ $patient->name }}</a></td>
                            <td class="px-4 py-3 text-slate-700">{{ $patient->display_phone }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $patient->email ?? '—' }}</td>
                            <td class="px-4 py-3 text-right">{{ $patient->appointments_count }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <x-pagination :paginator="$patients" class="mt-4" />
    @endif
</x-layouts.app>
