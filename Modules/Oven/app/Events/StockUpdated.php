<?php

namespace Modules\Oven\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Modules\Catalog\Models\Product;

/** Fired whenever a product's available quantity changes (batch, order, cancellation). */
class StockUpdated implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public string $productId;

    public string $slug;

    public int $availableQuantity;

    public function __construct(Product $product)
    {
        $this->productId = $product->hashid;
        $this->slug = $product->slug;
        $this->availableQuantity = $product->available_quantity;
    }

    public function broadcastOn(): Channel
    {
        return new Channel('oven');
    }

    public function broadcastAs(): string
    {
        return 'stock.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'product' => [
                'id' => $this->productId,
                'slug' => $this->slug,
                'available_quantity' => $this->availableQuantity,
            ],
        ];
    }
}
