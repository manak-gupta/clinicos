{{--
    Shared by the public booking page and the front-desk booking screen.
    Step 1 (GET): pick doctor + date, which reloads the page with that day's free slots.
    Step 2 (POST): pick a slot and enter the patient's details. Works with JavaScript disabled.
--}}
@props(['doctors', 'doctor', 'date', 'slots', 'pickerUrl', 'action', 'minDate' => null, 'maxDate' => null, 'frontDesk' => false])

<div class="grid gap-6 lg:grid-cols-[320px_1fr]">
    <form method="GET" action="{{ $pickerUrl }}" class="card flex flex-col gap-4 self-start">
        <h2 class="font-semibold">1. Doctor and date</h2>
        <div>
            <label for="doctor" class="label">Doctor</label>
            <select id="doctor" name="doctor" class="input">
                @foreach ($doctors as $d)
                    <option value="{{ $d->id }}" @selected($doctor?->id === $d->id)>{{ $d->name }} ({{ $d->specialty }})</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="date" class="label">Date</label>
            <input id="date" type="date" name="date" value="{{ $date->format('Y-m-d') }}" class="input"
                   @if ($minDate) min="{{ $minDate->format('Y-m-d') }}" @endif @if ($maxDate) max="{{ $maxDate->format('Y-m-d') }}" @endif>
        </div>
        <button type="submit" class="btn-secondary">Show available times</button>
    </form>

    <form method="POST" action="{{ $action }}" class="card flex flex-col gap-5">
        @csrf
        <input type="hidden" name="doctor_id" value="{{ $doctor?->id }}">
        <div>
            <h2 class="font-semibold">2. Choose a time <span class="font-normal text-slate-600">· {{ $doctor?->name }}, {{ $date->format('l j F') }}</span></h2>
            @error('slot')
                <p role="alert" class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">{{ $message }}</p>
            @enderror
            @error('doctor_id')
                <p role="alert" class="mt-2 rounded-lg bg-red-50 px-3 py-2 text-sm text-red-800">That doctor isn’t taking online bookings. Please choose another doctor above.</p>
            @enderror
            @if ($slots->isEmpty())
                <p class="mt-3 text-sm text-slate-600">No free times on this day. Please try another date{{ $doctors->count() > 1 ? ' or doctor' : '' }}.</p>
            @else
                <fieldset class="mt-3">
                    <legend class="sr-only">Available times</legend>
                    <div class="grid grid-cols-3 gap-2 sm:grid-cols-5">
                        @foreach ($slots as $slot)
                            @php($value = $slot->format('Y-m-d H:i'))
                            <label class="cursor-pointer">
                                <input type="radio" name="slot" value="{{ $value }}" class="peer sr-only" @checked(old('slot') === $value) required>
                                <span class="block rounded-lg border border-slate-300 py-2 text-center text-sm font-medium text-slate-800 transition peer-checked:border-brand-700 peer-checked:bg-brand-700 peer-checked:text-white peer-focus-visible:ring-4 peer-focus-visible:ring-brand-600/30">{{ $slot->format('g:i A') }}</span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endif
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label for="name" class="label">{{ $frontDesk ? 'Patient name' : 'Your name' }}</label>
                <input id="name" name="name" value="{{ old('name') }}" required autocomplete="name" class="input">
                @error('name') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="phone" class="label">Mobile number (WhatsApp)</label>
                <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" required autocomplete="tel" placeholder="+91 98765 43210" class="input">
                @error('phone') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="email" class="label">Email <span class="font-normal text-slate-600">(optional)</span></label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" class="input">
                @error('email') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="reason" class="label">Reason for visit <span class="font-normal text-slate-600">(optional)</span></label>
                <input id="reason" name="reason" value="{{ old('reason') }}" maxlength="500" class="input">
            </div>
        </div>

        {{-- Honeypot: hidden from people and screen readers; bots fill it in. --}}
        <div class="hidden" aria-hidden="true">
            <label for="website">Website</label>
            <input id="website" name="website" tabindex="-1" autocomplete="off">
        </div>

        <label class="flex items-start gap-3 text-sm text-slate-700">
            <input type="checkbox" name="consent" value="1" class="mt-0.5 size-4 accent-brand-700" @checked(old('consent')) required>
            <span>
                @if ($frontDesk)
                    The patient agreed to the clinic's privacy notice (stores contact details and appointment history to provide care and send reminders).
                @else
                    I agree that the clinic may store my contact details and appointment history to provide care and send me appointment reminders on WhatsApp/email. I can ask for my data to be deleted at any time.
                @endif
            </span>
        </label>
        @error('consent') <p class="-mt-3 text-sm text-red-700">{{ $message }}</p> @enderror
        @error('website') <p class="text-sm text-red-700">{{ $message }}</p> @enderror

        <button type="submit" class="btn self-start" @disabled($slots->isEmpty())>{{ $frontDesk ? 'Book appointment' : 'Confirm booking' }}</button>
    </form>
</div>
