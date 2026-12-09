<?php

use Illuminate\Console\Scheduling\Schedule;
use Modules\Catalog\Models\Product;
use Modules\Oven\Console\DemoTickCommand;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Models\Batch;

it('does nothing outside demo mode', function () {
    config(['app.demo' => false]);
    Product::factory()->count(3)->create();

    $this->artisan('oven:demo-tick')->assertSuccessful();

    expect(Batch::query()->count())->toBe(0);
});

it('keeps the demo oven moving', function () {
    config(['app.demo' => true]);
    $product = Product::factory()->create();
    Product::factory()->count(4)->create();

    $done = Batch::factory()->baking(60)->create(['product_id' => $product->id, 'baking_minutes' => 20, 'ready_at' => now()->subMinutes(40)]);
    $first = Batch::factory()->create(['product_id' => $product->id]);

    $this->artisan('oven:demo-tick')->assertSuccessful();

    expect($done->fresh()->status)->toBe(BatchStatus::Ready)
        ->and($first->fresh()->status)->toBe(BatchStatus::Baking)
        ->and(Batch::query()->where('status', BatchStatus::Baking)->count())->toBeLessThanOrEqual(DemoTickCommand::MAX_BAKING)
        ->and(Batch::query()->today()->where('status', BatchStatus::Scheduled)->count())->toBeGreaterThanOrEqual(DemoTickCommand::MIN_SCHEDULED)
        ->and($product->fresh()->available_quantity)->toBeGreaterThan(0);
});

it('runs every five minutes only in demo mode', function () {
    $event = collect(app(Schedule::class)->events())
        ->first(fn ($e) => str_contains($e->command ?? '', 'oven:demo-tick'));

    expect($event)->not->toBeNull()->and($event->expression)->toBe('*/5 * * * *');

    config(['app.demo' => false]);
    expect($event->filtersPass(app()))->toBeFalse();

    config(['app.demo' => true]);
    expect($event->filtersPass(app()))->toBeTrue();
});
