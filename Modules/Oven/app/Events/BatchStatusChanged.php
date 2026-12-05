<?php

namespace Modules\Oven\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Modules\Oven\Models\Batch;

/**
 * Fired on every batch action (create, start, ready, +/-, sold out).
 * Broadcast immediately (no queue) on the public "oven" channel for < 2 s latency.
 */
class BatchStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    /** @var array<string, mixed> */
    public array $batch;

    public function __construct(Batch $batch)
    {
        $this->batch = $batch->loadMissing('product')->toBroadcast();
    }

    public function broadcastOn(): Channel
    {
        return new Channel('oven');
    }

    public function broadcastAs(): string
    {
        return 'batch.status-changed';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return ['batch' => $this->batch];
    }
}
