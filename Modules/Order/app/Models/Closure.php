<?php

namespace Modules\Order\Models;

use Illuminate\Database\Eloquent\Model;

/** Exceptional closing day (holidays, inventory…). */
class Closure extends Model
{
    protected $fillable = ['date', 'reason'];

    protected function casts(): array
    {
        return ['date' => 'date'];
    }
}
