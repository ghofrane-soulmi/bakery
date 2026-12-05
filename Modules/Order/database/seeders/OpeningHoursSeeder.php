<?php

namespace Modules\Order\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Order\Models\PickupSlot;

/** Tuesday → Saturday 7:00–19:30, Sunday 7:30–13:00, closed on Monday. */
class OpeningHoursSeeder extends Seeder
{
    public function run(): void
    {
        PickupSlot::query()->delete();

        foreach ([2, 3, 4, 5, 6] as $weekday) {
            PickupSlot::query()->create(['weekday' => $weekday, 'opens_at' => '07:00', 'closes_at' => '19:30', 'slot_minutes' => 30, 'capacity' => 8]);
        }

        PickupSlot::query()->create(['weekday' => 0, 'opens_at' => '07:30', 'closes_at' => '13:00', 'slot_minutes' => 30, 'capacity' => 12]);
    }
}
