<?php

namespace Modules\Oven\Services;

use App\Support\LiveBroadcast;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Product;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Events\StockUpdated;
use Modules\Oven\Models\Batch;

/**
 * Owns products.available_quantity:
 *   available = Σ remaining_quantity of today's "ready" batches
 *             − quantities reserved by today's non-cancelled orders.
 */
class StockService
{
    public function computeAvailability(int $productId): int
    {
        $baked = (int) Batch::query()
            ->where('product_id', $productId)
            ->status(BatchStatus::Ready)
            ->where('ready_at', '>=', today())
            ->sum('remaining_quantity');

        return max(0, $baked - $this->reservedToday($productId));
    }

    public function reservedToday(int $productId): int
    {
        return (int) DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $productId)
            ->where('orders.status', '!=', 'cancelled')
            ->where('orders.pickup_slot_start', '>=', today())
            ->where('orders.pickup_slot_start', '<', today()->addDay())
            ->sum('order_items.quantity');
    }

    /** Recomputes the cached quantity and broadcasts StockUpdated when it changed. */
    public function refreshProduct(int $productId): Product
    {
        $product = Product::query()->lockForUpdate()->findOrFail($productId);
        $available = $this->computeAvailability($productId);

        if ($product->available_quantity !== $available) {
            $product->forceFill(['available_quantity' => $available])->save();
            LiveBroadcast::afterCommit(new StockUpdated($product));
        }

        return $product;
    }

    /** Nightly reset: yesterday's bread is not sold as fresh. */
    public function refreshAll(): void
    {
        Product::query()->pluck('id')->each(fn (int $id) => DB::transaction(fn () => $this->refreshProduct($id)));
    }
}
