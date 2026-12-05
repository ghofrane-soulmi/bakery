<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Modules\Catalog\Models\Product;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Events\BatchStatusChanged;
use Modules\Oven\Events\StockUpdated;
use Modules\Oven\Exceptions\InvalidBatchTransition;
use Modules\Oven\Models\Batch;
use Modules\Oven\Services\BatchService;
use Modules\Oven\Services\StockService;

beforeEach(function () {
    Event::fake([BatchStatusChanged::class, StockUpdated::class]);
    $this->service = app(BatchService::class);
    $this->product = Product::factory()->create(['baking_minutes' => 25]);
});

it('creates a scheduled batch with the product default baking time', function () {
    $batch = $this->service->createBatch(['product_id' => $this->product->id, 'quantity' => 24]);

    expect($batch->status)->toBe(BatchStatus::Scheduled)
        ->and($batch->remaining_quantity)->toBe(24)
        ->and($batch->baking_minutes)->toBe(25);

    Event::assertDispatched(BatchStatusChanged::class, fn ($e) => $e->batch['status'] === 'scheduled');
});

it('refuses a batch for an inactive product', function () {
    $this->product->update(['is_active' => false]);

    $this->service->createBatch(['product_id' => $this->product->id, 'quantity' => 10]);
})->throws(ModelNotFoundException::class);

it('starts baking and computes the expected ready time', function () {
    $this->freezeSecond(); // timestamps are stored to the second
    $batch = Batch::factory()->for($this->product)->create(['baking_minutes' => 30]);

    $batch = $this->service->startBaking($batch->id);

    expect($batch->status)->toBe(BatchStatus::Baking)
        ->and($batch->started_at->equalTo(now()))->toBeTrue()
        ->and($batch->ready_at->equalTo(now()->addMinutes(30)))->toBeTrue();

    Event::assertDispatched(BatchStatusChanged::class, fn ($e) => $e->batch['status'] === 'baking' && $e->batch['ready_at'] !== null);
});

it('marks a batch ready, makes it available and broadcasts the new stock', function () {
    $batch = Batch::factory()->for($this->product)->baking()->create(['quantity' => 20]);

    $this->service->markReady($batch->id);

    expect($batch->refresh()->status)->toBe(BatchStatus::Ready)
        ->and($this->product->refresh()->available_quantity)->toBe(20);

    Event::assertDispatched(StockUpdated::class, fn ($e) => $e->availableQuantity === 20 && $e->productId === $this->product->hashid);
    Event::assertDispatched(BatchStatusChanged::class, fn ($e) => $e->batch['status'] === 'ready');
});

it('rejects transitions outside the lifecycle', function () {
    $batch = Batch::factory()->for($this->product)->create(); // scheduled

    $this->service->markReady($batch->id);
})->throws(InvalidBatchTransition::class);

it('adjusts the remaining quantity and marks the batch sold out at zero', function () {
    $batch = Batch::factory()->for($this->product)->ready(remaining: 1)->create(['quantity' => 12]);

    $this->service->adjustQuantity($batch->id, -1);

    expect($batch->refresh()->status)->toBe(BatchStatus::SoldOut)
        ->and($batch->remaining_quantity)->toBe(0)
        ->and($batch->sold_out_at)->not->toBeNull()
        ->and($this->product->refresh()->available_quantity)->toBe(0);

    // +1 after a mistaken sale puts it back on sale.
    $this->service->adjustQuantity($batch->id, +1);

    expect($batch->refresh()->status)->toBe(BatchStatus::Ready)
        ->and($this->product->refresh()->available_quantity)->toBe(1);
});

it('never exceeds the baked quantity when adding pieces', function () {
    $batch = Batch::factory()->for($this->product)->ready(remaining: 12)->create(['quantity' => 12]);

    $this->service->adjustQuantity($batch->id, +1);

    expect($batch->refresh()->remaining_quantity)->toBe(12);
});

it('marks a ready batch sold out', function () {
    $batch = Batch::factory()->for($this->product)->ready()->create(['quantity' => 8]);

    $this->service->markSoldOut($batch->id);

    expect($batch->refresh()->status)->toBe(BatchStatus::SoldOut)
        ->and($batch->remaining_quantity)->toBe(0)
        ->and($this->product->refresh()->available_quantity)->toBe(0);
});

it('only lets a scheduled batch be deleted', function () {
    $batch = Batch::factory()->for($this->product)->baking()->create();

    $this->service->deleteBatch($batch->id);
})->throws(InvalidBatchTransition::class);

it('subtracts today\'s non-cancelled orders from the available quantity', function () {
    Batch::factory()->for($this->product)->ready()->create(['quantity' => 30]);

    $customerId = DB::table('customers')->insertGetId(['name' => 'Léa', 'email' => 'lea@example.com', 'phone' => '0600000000']);

    foreach (['new' => 4, 'cancelled' => 10] as $status => $quantity) {
        $orderId = DB::table('orders')->insertGetId([
            'number' => 'CMD-'.$status,
            'customer_id' => $customerId,
            'pickup_slot_start' => today()->setTime(16, 0),
            'status' => $status,
            'total' => 10,
        ]);
        DB::table('order_items')->insert(['order_id' => $orderId, 'product_id' => $this->product->id, 'quantity' => $quantity, 'unit_price' => 1]);
    }

    $product = app(StockService::class)->refreshProduct($this->product->id);

    expect($product->available_quantity)->toBe(26);
});

it('does not leak personal data in broadcast payloads', function () {
    $batch = Batch::factory()->for($this->product)->ready()->create();

    $payload = (new BatchStatusChanged($batch))->broadcastWith();

    expect(json_encode($payload))->not->toContain('created_by')
        ->and($payload['batch']['id'])->toBe($batch->hashid)
        ->and($payload['batch']['product'])->toHaveKeys(['id', 'name', 'slug', 'available_quantity']);
});
