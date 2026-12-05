<?php

namespace Modules\Oven\Services;

use App\Support\LiveBroadcast;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Catalog\Models\Product;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Events\BatchStatusChanged;
use Modules\Oven\Exceptions\InvalidBatchTransition;
use Modules\Oven\Models\Batch;

/**
 * Every change to a batch goes through here: the database is updated inside a
 * transaction (row locked), then the public site is notified via broadcast events
 * (dispatched after commit).
 */
class BatchService
{
    public function __construct(private readonly StockService $stock) {}

    /** @return Collection<int, Batch> */
    public function listTodayBatches(): Collection
    {
        return Batch::query()->today()->with('product')->latest()->get();
    }

    public function getBatch(int $id): Batch
    {
        return Batch::query()->with('product')->findOrFail($id);
    }

    /**
     * @param  array{product_id: int, quantity: int, baking_minutes?: int|null}  $data
     */
    public function createBatch(array $data, ?int $userId = null): Batch
    {
        return DB::transaction(function () use ($data, $userId) {
            $product = Product::query()->active()->findOrFail($data['product_id']);

            $batch = Batch::query()->create([
                'product_id' => $product->id,
                'quantity' => $data['quantity'],
                'remaining_quantity' => $data['quantity'],
                'baking_minutes' => $data['baking_minutes'] ?? $product->baking_minutes,
                'status' => BatchStatus::Scheduled,
                'created_by' => $userId,
            ]);

            LiveBroadcast::afterCommit(new BatchStatusChanged($batch));

            return $batch;
        });
    }

    /**
     * Only a scheduled batch can be edited.
     *
     * @param  array{quantity?: int, baking_minutes?: int}  $data
     */
    public function updateBatch(int $id, array $data): Batch
    {
        return DB::transaction(function () use ($id, $data) {
            $batch = $this->lock($id);
            $this->ensureScheduled($batch);

            $batch->fill(array_intersect_key($data, array_flip(['quantity', 'baking_minutes'])));
            $batch->remaining_quantity = $batch->quantity;
            $batch->save();

            LiveBroadcast::afterCommit(new BatchStatusChanged($batch));

            return $batch;
        });
    }

    public function deleteBatch(int $id): void
    {
        DB::transaction(function () use ($id) {
            $batch = $this->lock($id);
            $this->ensureScheduled($batch);
            $batch->delete();
        });
    }

    public function startBaking(int $id): Batch
    {
        return DB::transaction(function () use ($id) {
            $batch = $this->lock($id);
            $this->transition($batch, BatchStatus::Baking);

            $batch->started_at = now();
            $batch->ready_at = now()->addMinutes($batch->baking_minutes);
            $batch->save();

            LiveBroadcast::afterCommit(new BatchStatusChanged($batch));

            return $batch;
        });
    }

    public function markReady(int $id): Batch
    {
        return DB::transaction(function () use ($id) {
            $batch = $this->lock($id);
            $this->transition($batch, BatchStatus::Ready);

            $batch->ready_at = now();
            $batch->save();

            $this->stock->refreshProduct($batch->product_id);
            LiveBroadcast::afterCommit(new BatchStatusChanged($batch->refresh()));

            return $batch;
        });
    }

    /**
     * +1 / −1 on what is left of a batch (walk-in sale, breakage, recount).
     * Reaching 0 marks the batch sold out; +1 on a sold-out batch puts it back on sale.
     */
    public function adjustQuantity(int $id, int $delta): Batch
    {
        return DB::transaction(function () use ($id, $delta) {
            $batch = $this->lock($id);

            if ($batch->status === BatchStatus::Scheduled || $batch->status === BatchStatus::Baking) {
                // Before it leaves the oven, adjusting changes the planned quantity.
                $batch->quantity = max(1, min(500, $batch->quantity + $delta));
                $batch->remaining_quantity = $batch->quantity;
            } else {
                $batch->remaining_quantity = max(0, min($batch->quantity, $batch->remaining_quantity + $delta));

                if ($batch->remaining_quantity === 0) {
                    $batch->status = BatchStatus::SoldOut;
                    $batch->sold_out_at ??= now();
                } elseif ($batch->status === BatchStatus::SoldOut) {
                    $batch->status = BatchStatus::Ready;
                    $batch->sold_out_at = null;
                }
            }

            $batch->save();

            $this->stock->refreshProduct($batch->product_id);
            LiveBroadcast::afterCommit(new BatchStatusChanged($batch->refresh()));

            return $batch;
        });
    }

    public function markSoldOut(int $id): Batch
    {
        return DB::transaction(function () use ($id) {
            $batch = $this->lock($id);
            $this->transition($batch, BatchStatus::SoldOut);

            $batch->remaining_quantity = 0;
            $batch->sold_out_at = now();
            $batch->save();

            $this->stock->refreshProduct($batch->product_id);
            LiveBroadcast::afterCommit(new BatchStatusChanged($batch->refresh()));

            return $batch;
        });
    }

    private function lock(int $id): Batch
    {
        return Batch::query()->with('product')->lockForUpdate()->findOrFail($id);
    }

    private function transition(Batch $batch, BatchStatus $to): void
    {
        if (! $batch->status->canTransitionTo($to)) {
            throw InvalidBatchTransition::make($batch->status, $to);
        }

        $batch->status = $to;
    }

    private function ensureScheduled(Batch $batch): void
    {
        if ($batch->status !== BatchStatus::Scheduled) {
            throw InvalidBatchTransition::notEditable();
        }
    }
}
