<?php

namespace Modules\Order\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Modules\Order\Models\Closure;
use Modules\Order\Models\Order;
use Modules\Order\Models\PickupSlot;

/** 30-minute pickup slots generated from the opening hours, with a capacity per slot. */
class PickupSlotService
{
    /** Minimum time between ordering and pickup, so the team can prepare the bag. */
    public const LEAD_MINUTES = 30;

    /** How many days ahead customers can book. */
    public const HORIZON_DAYS = 7;

    /**
     * Bookable days with their slots.
     *
     * @return array<int, array{date: string, label: string, is_today: bool, slots: array<int, array{start: string, label: string, remaining: int}>}>
     */
    public function listAvailableDays(?int $days = null): array
    {
        $result = [];

        for ($i = 0; $i < ($days ?? self::HORIZON_DAYS); $i++) {
            $day = today()->addDays($i);
            $slots = array_values(array_filter($this->slotsFor($day), fn (array $s) => $s['remaining'] > 0));

            if ($slots === []) {
                continue;
            }

            $result[] = [
                'date' => $day->toDateString(),
                'label' => $i === 0 ? 'Aujourd’hui' : ($i === 1 ? 'Demain' : ucfirst($day->translatedFormat('l j F'))),
                'is_today' => $i === 0,
                'slots' => $slots,
            ];
        }

        return $result;
    }

    /**
     * Every slot of a day (bookable or not), with the remaining capacity.
     *
     * @return array<int, array{start: string, label: string, remaining: int}>
     */
    public function slotsFor(Carbon $day): array
    {
        if ($this->isClosed($day)) {
            return [];
        }

        $booked = Order::query()
            ->notCancelled()
            ->forPickupOn($day)
            ->selectRaw('pickup_slot_start, count(*) as total')
            ->groupBy('pickup_slot_start')
            ->pluck('total', 'pickup_slot_start')
            ->mapWithKeys(fn ($total, $start) => [Carbon::parse($start)->format('H:i') => (int) $total]);

        $earliest = now()->addMinutes(self::LEAD_MINUTES);
        $slots = [];

        foreach ($this->periodsFor($day) as $period) {
            $start = $day->copy()->setTimeFromTimeString($period->opens_at);
            $close = $day->copy()->setTimeFromTimeString($period->closes_at);

            while ($start->copy()->addMinutes($period->slot_minutes)->lte($close)) {
                if ($start->gte($earliest)) {
                    $slots[] = [
                        'start' => $start->format('Y-m-d H:i'),
                        'label' => $start->format('H\hi').' – '.$start->copy()->addMinutes($period->slot_minutes)->format('H\hi'),
                        'remaining' => max(0, $period->capacity - ($booked[$start->format('H:i')] ?? 0)),
                    ];
                }
                $start->addMinutes($period->slot_minutes);
            }
        }

        return $slots;
    }

    /** A slot is bookable if it exists in the opening hours, is far enough ahead and not full. */
    public function isBookable(Carbon $start): bool
    {
        if ($start->gt(today()->addDays(self::HORIZON_DAYS))) {
            return false;
        }

        $key = $start->format('Y-m-d H:i');

        return collect($this->slotsFor($start->copy()->startOfDay()))
            ->contains(fn (array $slot) => $slot['start'] === $key && $slot['remaining'] > 0);
    }

    public function isClosed(Carbon $day): bool
    {
        return Closure::query()->whereDate('date', $day->toDateString())->exists();
    }

    /** @return Collection<int, PickupSlot> */
    private function periodsFor(Carbon $day): Collection
    {
        return PickupSlot::query()->where('weekday', $day->dayOfWeek)->orderBy('opens_at')->get();
    }
}
