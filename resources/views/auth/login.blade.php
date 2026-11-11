<x-layouts.public title="Staff sign in | ClinicOS">
    <x-slot:head><meta name="robots" content="noindex"></x-slot:head>
    <div class="mx-auto grid max-w-4xl gap-8 md:grid-cols-2">
        <form method="POST" action="{{ route('login') }}" class="card flex flex-col gap-4">
            @csrf
            <h1 class="text-2xl font-bold tracking-tight">Staff sign in</h1>
            <div>
                <label for="email" class="label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username" class="input">
                @error('email') <p role="alert" class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" type="password" name="password" required autocomplete="current-password" class="input">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700"><input type="checkbox" name="remember" class="size-4 accent-brand-700"> Keep me signed in</label>
            <button type="submit" class="btn">Sign in</button>
        </form>

        @if ($demo)
            <div class="card">
                <h2 class="font-semibold">Try the demo</h2>
                <p class="mt-1 text-sm text-slate-700">Sign in to Sunrise Dental Clinic as one of its staff. Each role sees something different:</p>
                <div class="mt-4 flex flex-col gap-3">
                    @foreach ([
                        ['admin', 'Clinic admin', 'Everything, plus the patient-record access log.'],
                        ['doctor', 'Doctor', 'Own appointments and patients; writes visit notes.'],
                        ['receptionist', 'Receptionist', 'Bookings and contact details; no clinical notes.'],
                    ] as [$role, $label, $hint])
                        <form method="POST" action="{{ route('login.demo') }}">
                            @csrf
                            <input type="hidden" name="role" value="{{ $role }}">
                            <button type="submit" class="w-full rounded-lg border border-slate-300 px-4 py-3 text-left transition hover:border-brand-600 hover:bg-brand-50">
                                <span class="block font-semibold text-brand-800">Sign in as {{ $label }}</span>
                                <span class="block text-sm text-slate-700">{{ $hint }}</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</x-layouts.public>
