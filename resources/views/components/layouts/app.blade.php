@props(['title'])
@php($user = auth()->user())
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Staff pages hold patient data: never index them. --}}
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} · {{ $user->clinic->name }} · ClinicOS</title>
    @vite('resources/css/app.css')
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center gap-x-6 gap-y-2 px-5 py-3">
            <a href="{{ route('app.dashboard') }}" class="font-bold tracking-tight text-brand-800">{{ $user->clinic->name }}</a>
            <nav class="flex flex-wrap gap-1 text-sm" aria-label="Main">
                @php($links = array_filter([
                    ['app.dashboard', 'Today'],
                    ['app.appointments.index', 'Appointments'],
                    ['app.patients.index', 'Patients'],
                    $user->can('view-access-log') ? ['app.access-log', 'Access log'] : null,
                ]))
                @foreach ($links as [$route, $label])
                    <a href="{{ route($route) }}" @class(['rounded-md px-3 py-1.5 font-medium', 'bg-brand-50 text-brand-800' => request()->routeIs($route.'*'), 'text-slate-700 hover:bg-slate-100' => ! request()->routeIs($route.'*')])>{{ $label }}</a>
                @endforeach
            </nav>
            <div class="ml-auto flex items-center gap-3 text-sm">
                <span class="text-slate-700">{{ $user->name }} <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs font-medium text-slate-700">{{ $user->role->label() }}</span></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="btn-secondary">Sign out</button>
                </form>
            </div>
        </div>
    </header>

    <main class="mx-auto max-w-6xl px-5 py-8">
        @if (session('status'))
            <p role="status" class="mb-6 rounded-lg border border-brand-100 bg-brand-50 px-4 py-3 text-sm text-brand-900">{{ session('status') }}</p>
        @endif
        {{ $slot }}
    </main>
</body>
</html>
