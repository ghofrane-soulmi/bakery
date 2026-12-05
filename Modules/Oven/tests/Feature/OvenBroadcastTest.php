<?php

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Modules\Catalog\Models\Product;
use Modules\Oven\Events\BatchStatusChanged;
use Modules\Oven\Events\StockUpdated;
use Modules\Oven\Livewire\LiveBadge;
use Modules\Oven\Livewire\LiveOven;
use Modules\Oven\Models\Batch;
use Modules\Oven\Services\BatchService;

it('broadcasts batch and stock events on the public oven channel without queueing', function () {
    $batch = Batch::factory()->ready()->create();

    foreach ([new BatchStatusChanged($batch), new StockUpdated($batch->product)] as $event) {
        expect($event)->toBeInstanceOf(ShouldBroadcastNow::class)
            ->and($event->broadcastOn())->toBeInstanceOf(Channel::class)
            ->and($event->broadcastOn()->name)->toBe('oven');
    }

    expect((new BatchStatusChanged($batch))->broadcastAs())->toBe('batch.status-changed')
        ->and((new StockUpdated($batch->product))->broadcastAs())->toBe('stock.updated');
});

it('keeps the back-office action working when the WebSocket server is down', function () {
    config(['broadcasting.default' => 'reverb', 'broadcasting.connections.reverb.options.port' => 1]);
    $batch = Batch::factory()->baking()->create();

    app(BatchService::class)->markReady($batch->id);

    expect($batch->refresh()->status->value)->toBe('ready');
});

it('renders the live oven section with baking and recent batches', function () {
    Event::fake();
    $croissant = Product::factory()->create(['name' => 'Croissant pur beurre']);
    $baguette = Product::factory()->create(['name' => 'Baguette tradition']);
    Batch::factory()->for($croissant)->baking()->create();
    Batch::factory()->for($baguette)->ready()->create();

    Livewire::test(LiveOven::class)
        ->assertSee('Ce qui cuit en ce moment')
        ->assertSee('Croissant pur beurre')
        ->assertSee('Baguette tradition');
});

it('refreshes the live badge when a batch event is received', function () {
    Event::fake();
    $component = Livewire::test(LiveBadge::class)->assertSet('count', 0);

    Batch::factory()->baking()->count(2)->create();

    $component->dispatch('echo:oven,.batch.status-changed')->assertSet('count', 2)->assertSee('2 fournées');
});

it('exposes the oven state as JSON for the polling fallback', function () {
    Event::fake();
    Batch::factory()->baking()->create();

    $this->getJson('/api/oven')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.baking_count', 1)
        ->assertJsonStructure(['data' => ['baking', 'recent', 'showcase', 'generated_at']]);
});

it('serves the home page with the live section and badge', function () {
    Event::fake();

    $this->get('/')->assertOk()->assertSee('En direct du four')->assertSee('En direct ·', false);
});
