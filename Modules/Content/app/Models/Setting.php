<?php

namespace Modules\Content\Models;

use Illuminate\Database\Eloquent\Model;

/** Key / JSON value store for editable site content (address, socials, "notre histoire"…). */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
