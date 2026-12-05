<?php

namespace Modules\Order\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;

class OrderStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public Order $order, public OrderStatus $from) {}

    public function broadcastOn(): array
    {
        return [new PrivateChannel('back-office')];
    }

    public function broadcastAs(): string
    {
        return 'order.status-changed';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'number' => $this->order->number,
            'from' => $this->from->value,
            'to' => $this->order->status->value,
        ];
    }
}
