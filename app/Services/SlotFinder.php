<?php

namespace App\Services;

use App\Models\Doctor;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Computes a doctor's bookable appointment slots for one day.
 *
 * Slots come from the doctor's weekly schedule (in the clinic's timezone), cut into
 * slot_minutes pieces, minus slots already taken by a live appointment and minus anything
 * starting within the minimum lead time. Returned slots are in the clinic's timezone.
 */
class SlotFinder
{
    public const LEAD_MINUTES = 60;

    /**
     * @return Collection<int, CarbonImmutable>
     */
    public function forDay(Doctor $doctor, CarbonImmutable $date): Collection
    {
        $doctor->loadMissing(['clinic', 'schedules']);
        $timezone = $doctor->clinic->timezone;
        $day = $date->setTimezone($timezone)->startOfDay();
        $earliest = CarbonImmutable::now($timezone)->addMinutes(self::LEAD_MINUTES);

        $taken = $doctor->appointments()
            ->active()
            ->whereBetween('starts_at', [$day->utc(), $day->endOfDay()->utc()])
            ->pluck('starts_at')
            ->map(fn (CarbonImmutable $start): string => $start->utc()->toDateTimeString())
            ->flip();

        $slots = collect();
        foreach ($doctor->schedules->where('weekday', $day->dayOfWeek) as $block) {
            $cursor = $day->setTimeFromTimeString($block->starts_at);
            $end = $day->setTimeFromTimeString($block->ends_at);

            while ($cursor->addMinutes($doctor->slot_minutes)->lessThanOrEqualTo($end)) {
                if ($cursor->greaterThanOrEqualTo($earliest) && ! $taken->has($cursor->utc()->toDateTimeString())) {
                    $slots->push($cursor);
                }
                $cursor = $cursor->addMinutes($doctor->slot_minutes);
            }
        }

        return $slots->sort()->values();
    }

    public function isAvailable(Doctor $doctor, CarbonImmutable $startsAt): bool
    {
        return $this->forDay($doctor, $startsAt)
            ->contains(fn (CarbonImmutable $slot): bool => $slot->equalTo($startsAt));
    }
}
