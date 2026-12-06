<?php

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Carbon;
use Modules\Catalog\Models\Product;
use Modules\Oven\Models\Batch;

it('clears yesterday’s stock at the start of a new day', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 18:00'));
    $product = Product::factory()->create();
    Batch::factory()->ready(12)->create(['product_id' => $product->id, 'quantity' => 12]);
    $this->artisan('oven:reset-stock')->assertSuccessful();
    expect($product->fresh()->available_quantity)->toBe(12);

    Carbon::setTestNow(Carbon::parse('2026-12-09 00:01'));
    $this->artisan('oven:reset-stock')->assertSuccessful();
    expect($product->fresh()->available_quantity)->toBe(0);

    Carbon::setTestNow();
});

it('is scheduled every night at 00:01', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command ?? '', 'oven:reset-stock'));

    expect($event)->not->toBeNull()
        ->and($event->expression)->toBe('1 0 * * *');
});
