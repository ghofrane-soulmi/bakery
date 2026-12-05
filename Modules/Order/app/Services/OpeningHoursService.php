<?php

namespace Modules\Order\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Modules\Order\Models\Closure;
use Modules\Order\Models\PickupSlot;

class OpeningHoursService
{
    public const CACHE_KEY = 'order.opening-hours';

    /**
     * Week overview, Monday first: [['day' => 'Mardi', 'periods' => ['07:00 – 13:30', …], 'is_today' => bool], …]
     *
     * @return array<int, array{day: string, weekday: int, periods: array<int, string>, is_today: bool}>
     */
    public function getWeek(): array
    {
        $slots = Cache::remember(self::CACHE_KEY, now()->addDay(), fn () => PickupSlot::query()
            ->orderBy('opens_at')
            ->get(['weekday', 'opens_at', 'closes_at'])
            ->groupBy('weekday')
            ->map(fn ($periods) => $periods->map(fn (PickupSlot $s) => $this->format($s->opens_at).' – '.$this->format($s->closes_at))->all())
            ->all());

        return collect(PickupSlot::WEEKDAYS)
            ->map(fn (string $label, int $weekday) => [
                'day' => $label,
                'weekday' => $weekday,
                'periods' => $slots[$weekday] ?? [],
                'is_today' => now()->dayOfWeek === $weekday,
            ])
            ->values()
            ->all();
    }

    public function isOpenAt(Carbon $moment): bool
    {
        if (Closure::query()->whereDate('date', $moment->toDateString())->exists()) {
            return false;
        }

        $time = $moment->format('H:i:s');

        return PickupSlot::query()
            ->where('weekday', $moment->dayOfWeek)
            ->where('opens_at', '<=', $time)
            ->where('closes_at', '>', $time)
            ->exists();
    }

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    private function format(string $time): string
    {
        return str_replace(':', 'h', substr($time, 0, 5));
    }
}
