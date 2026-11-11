@props(['title', 'description' => null, 'clinic' => null])
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
    @if ($description)
        <meta name="description" content="{{ $description }}">
        <meta property="og:description" content="{{ $description }}">
    @endif
    <meta property="og:title" content="{{ $title }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/favicon.ico">
    {{-- CSS only: public pages ship no JavaScript at all. --}}
    @vite('resources/css/app.css')
    {{ $head ?? '' }}
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 antialiased">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-4 px-5 py-4">
            @if ($clinic)
                <a href="{{ route('clinic.show', $clinic) }}" class="text-lg font-bold tracking-tight text-brand-800">{{ $clinic->name }}</a>
                <div class="flex items-center gap-3">
                    <a href="tel:{{ preg_replace('/\s+/', '', $clinic->phone) }}" class="hidden text-sm text-slate-600 sm:inline">{{ $clinic->phone }}</a>
                    <a href="{{ route('booking.create', $clinic) }}" class="btn">Book appointment</a>
                </div>
            @else
                <a href="{{ route('home') }}" class="text-lg font-bold tracking-tight text-brand-800">ClinicOS</a>
                <a href="{{ route('login') }}" class="btn-secondary">Staff sign in</a>
            @endif
        </div>
    </header>

    <main class="mx-auto max-w-5xl px-5 py-10">
        {{ $slot }}
    </main>

    <footer class="mx-auto max-w-5xl px-5 pb-10 text-sm text-slate-600">
        @if ($clinic)
            {{ $clinic->name }} · {{ $clinic->address }}, {{ $clinic->city }} ·
        @endif
        Powered by <a href="{{ route('home') }}" class="underline">ClinicOS</a>
    </footer>
</body>
</html>
