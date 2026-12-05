<?php

namespace Modules\Order\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One opening period of a weekday (a day can have several, e.g. morning and afternoon).
 * Click and collect slots are derived from it: every `slot_minutes`, at most `capacity` orders.
 */
class PickupSlot extends Model
{
    public const WEEKDAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 0 => 'Dimanche'];

    protected $fillable = ['weekday', 'opens_at', 'closes_at', 'slot_minutes', 'capacity'];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'slot_minutes' => 'integer',
            'capacity' => 'integer',
        ];
    }

    public function weekdayLabel(): string
    {
        return self::WEEKDAYS[$this->weekday];
    }
}
