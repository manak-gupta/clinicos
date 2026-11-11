<?php

namespace App\Http\Controllers;

use App\Models\Clinic;
use App\Models\Doctor;
use Illuminate\View\View;

/**
 * A clinic's public website: server-rendered, no JavaScript, with schema.org structured data
 * (the same checks SiteDoctor runs), so it's fast and eligible for rich results.
 */
class ClinicPageController extends Controller
{
    private const DAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    public function show(Clinic $clinic): View
    {
        $doctors = Doctor::active()->with('schedules')->orderBy('name')->get();

        $hours = $doctors->flatMap->schedules
            ->groupBy('weekday')
            ->sortKeys()
            ->map(fn ($blocks) => $blocks->map(fn ($b) => substr($b->starts_at, 0, 5).'-'.substr($b->ends_at, 0, 5))->unique()->sort()->values());

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => $clinic->specialty_type,
            'name' => $clinic->name,
            'description' => $clinic->tagline,
            'telephone' => $clinic->phone,
            'email' => $clinic->email,
            'url' => route('clinic.show', $clinic),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $clinic->address,
                'addressLocality' => $clinic->city,
                'addressCountry' => 'IN',
            ],
            'openingHoursSpecification' => $hours->map(fn ($ranges, $day) => $ranges->map(fn ($r) => [
                '@type' => 'OpeningHoursSpecification',
                'dayOfWeek' => self::DAYS[$day],
                'opens' => substr($r, 0, 5),
                'closes' => substr($r, 6, 5),
            ]))->flatten(1)->values()->all(),
            'employee' => $doctors->map(fn (Doctor $d) => ['@type' => 'Person', 'name' => $d->name, 'jobTitle' => $d->specialty])->all(),
        ];

        return view('clinic.show', [
            'clinic' => $clinic,
            'doctors' => $doctors,
            'hours' => $hours->mapWithKeys(fn ($ranges, $day) => [self::DAYS[$day] => $ranges]),
            // JSON_HEX_TAG encodes "<" and ">", so a clinic name containing "</script>" can't
            // break out of the JSON-LD script block.
            'jsonLd' => json_encode(array_filter($jsonLd), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    }
}
