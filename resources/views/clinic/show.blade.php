<x-layouts.public :clinic="$clinic" :title="$clinic->name.' | '.$clinic->city.' | Book an appointment online'" :description="$clinic->tagline.'. Book an appointment online with '.$clinic->name.' in '.$clinic->city.'.'">
    <x-slot:head>
        {{-- Encoded with JSON_HEX_TAG in the controller, so it can't break out of the script tag. --}}
        <script type="application/ld+json">{!! $jsonLd !!}</script>
    </x-slot:head>

    <section class="grid gap-8 md:grid-cols-[1fr_300px]">
        <div>
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $clinic->name }}</h1>
            <p class="mt-2 text-lg text-slate-700">{{ $clinic->tagline }}</p>
            <p class="mt-5 leading-relaxed text-slate-800">{{ $clinic->about }}</p>
            <a href="{{ route('booking.create', $clinic) }}" class="btn mt-6">Book an appointment</a>
        </div>
        <aside class="card text-sm">
            <h2 class="font-semibold">Visit us</h2>
            <p class="mt-2 text-slate-700">{{ $clinic->address }}<br>{{ $clinic->city }}</p>
            <p class="mt-3"><a href="tel:{{ preg_replace('/\s+/', '', $clinic->phone) }}" class="font-medium text-brand-700">{{ $clinic->phone }}</a></p>
            @if ($hours->isNotEmpty())
                <h3 class="mt-4 font-semibold">Opening hours</h3>
                <dl class="mt-2 grid grid-cols-[auto_1fr] gap-x-4 gap-y-1 text-slate-700">
                    @foreach ($hours as $day => $ranges)
                        <dt>{{ $day }}</dt>
                        <dd>{{ $ranges->implode(', ') }}</dd>
                    @endforeach
                </dl>
            @endif
        </aside>
    </section>

    <section class="mt-12" aria-labelledby="doctors">
        <h2 id="doctors" class="text-xl font-semibold">Our doctors</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2">
            @foreach ($doctors as $doctor)
                <article class="card">
                    <h3 class="font-semibold">{{ $doctor->name }}</h3>
                    <p class="text-sm text-brand-800">{{ $doctor->specialty }}@if ($doctor->qualification) · {{ $doctor->qualification }}@endif</p>
                    <p class="mt-2 text-sm text-slate-700">{{ $doctor->bio }}</p>
                    <a href="{{ route('booking.create', [$clinic, 'doctor' => $doctor->id]) }}" class="mt-3 inline-block text-sm font-semibold text-brand-700 underline">Book with {{ \Illuminate\Support\Str::of($doctor->name)->after('Dr. ')->before(' ') }}</a>
                </article>
            @endforeach
        </div>
    </section>
</x-layouts.public>
