<?php

namespace App\Services\Booking;

use App\Models\DiningTable;
use App\Models\Hall;
use App\Support\LocalTime;
use Carbon\CarbonImmutable;

/**
 * План залу на головній (частина 1, п. 5.1): найближчий вечір, коли можна забронювати столик,
 * кілька годин на вибір і справжня зайнятість столиків на кожну з них.
 */
class HallPreview
{
    // Наскільки днів уперед шукати вечір: далі «найближчий вечір» уже нічого гостеві не каже
    private const DAYS_AHEAD = 7;

    private const EVENING_FROM = 18;

    private const MAX_TIMES = 4;

    private const DEFAULT_TIME = '19:00';

    public function __construct(private readonly AvailabilityService $availability) {}

    /**
     * @return array{hall: Hall, date: string, dateLabel: string, time: string, times: list<string>, free: array<string, list<int>>}|null
     */
    public function build(?string $holdOwner = null): ?array
    {
        $hall = Hall::query()
            ->where('is_active', true)
            ->whereHas('tables', fn ($query) => $query->where('is_active', true))
            ->orderBy('sort')
            ->with(['tables' => fn ($query) => $query->where('is_active', true)->orderBy('id')])
            ->first();

        if ($hall === null) {
            return null;
        }

        $slots = $this->nearestEvening();

        if ($slots === []) {
            return null;
        }

        $free = [];

        foreach ($slots as $slot) {
            $states = $this->availability->tableStates($slot, null, $holdOwner);

            // values(): із пропусками в ключах список у браузері став би об'єктом
            $free[$slot->format('H:i')] = $hall->tables
                ->filter(fn (DiningTable $table) => ($states[$table->id] ?? null) === AvailabilityService::STATE_FREE)
                ->values()
                ->modelKeys();
        }

        $times = array_keys($free);
        $time = $times[0];

        if (in_array(self::DEFAULT_TIME, $times, true)) {
            $time = self::DEFAULT_TIME;
        }

        return [
            'hall' => $hall,
            'date' => $slots[0]->format('Y-m-d'),
            'dateLabel' => LocalTime::dateLabel($slots[0]),
            'time' => $time,
            'times' => $times,
            'free' => $free,
        ];
    }

    /**
     * Рівні години найближчого вечора; якщо заклад увечері не працює — останні слоти найближчого дня.
     *
     * @return list<CarbonImmutable>
     */
    private function nearestEvening(): array
    {
        $fallback = [];

        for ($i = 0; $i <= self::DAYS_AHEAD; $i++) {
            $slots = $this->availability->slotTimes(LocalTime::now()->addDays($i));
            $evening = array_values(array_filter(
                $slots,
                fn (CarbonImmutable $slot) => $slot->hour >= self::EVENING_FROM && $slot->minute === 0,
            ));

            if ($evening !== []) {
                return array_slice($evening, 0, self::MAX_TIMES);
            }

            if ($fallback === []) {
                $fallback = array_slice($slots, -self::MAX_TIMES);
            }
        }

        return $fallback;
    }
}
