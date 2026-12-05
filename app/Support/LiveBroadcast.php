<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * Dispatches a broadcast event once the current transaction commits, and never lets a
 * WebSocket failure break the business action: the database stays the source of truth,
 * visitors fall back to polling /api/oven (US-05) and the error is reported.
 */
class LiveBroadcast
{
    public static function afterCommit(object $event): void
    {
        DB::afterCommit(static fn () => rescue(static fn () => event($event), report: true));
    }
}
