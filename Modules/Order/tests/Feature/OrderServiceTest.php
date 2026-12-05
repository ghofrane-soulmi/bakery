<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Mail;
use Modules\Catalog\Models\Product;
use Modules\Customer\Models\Customer;
use Modules\Oven\Events\StockUpdated;
use Modules\Oven\Models\Batch;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Exceptions\OrderException;
use Modules\Order\Mail\OrderConfirmationMail;
use Modules\Order\Models\Closure;
use Modules\Order\Models\Order;
use Modules\Order\Models\PickupSlot;
use Modules\Order\Services\OrderService;
use Modules\Order\Services\PickupSlotService;
use Modules\Oven\Services\StockService;

beforeEach(function () {
    // Wednesday 10:00 — the shop is open 07:00–19:30 every day in these tests.
    Carbon::setTestNow(Carbon::parse('2026-12-09 10:00:00'));
    foreach (range(0, 6) as $weekday) {
        PickupSlot::query()->create(['weekday' => $weekday, 'opens_at' => '07:00', 'closes_at' => '19:30', 'slot_minutes' => 30, 'capacity' => 2]);
    }

    Mail::fake();
    Event::fake([OrderPlaced::class, StockUpdated::class]);

    $this->croissant = Product::factory()->create(['name' => 'Croissant', 'price' => 1.40]);
    Batch::factory()->ready(10)->create(['product_id' => $this->croissant->id, 'quantity' => 10]);
    app(StockService::class)->refreshProduct($this->croissant->id);

    $this->service = app(OrderService::class);
    $this->order = fn (array $overrides = []) => $this->service->createOrder(array_merge([
        'name' => 'Camille Martin',
        'email' => 'camille@example.com',
        'phone' => '06 12 34 56 78',
        'pickup_slot_start' => '2026-12-09 12:00',
        'items' => [$this->croissant->id => 3],
    ], $overrides));
});

afterEach(fn () => Carbon::setTestNow());

it('places an order, reserves the stock and sends the confirmation', function () {
    $order = ($this->order)();

    expect($order->number)->toBe('CMD-2026-0001')
        ->and($order->status)->toBe(OrderStatus::New)
        ->and((float) $order->total)->toBe(4.2)
        ->and($order->items)->toHaveCount(1)
        ->and($this->croissant->fresh()->available_quantity)->toBe(7);

    Mail::assertQueued(OrderConfirmationMail::class, fn ($mail) => $mail->hasTo('camille@example.com'));
    Event::assertDispatched(StockUpdated::class, fn ($e) => $e->availableQuantity === 7);
    Event::assertDispatched(OrderPlaced::class);
});

it('numbers orders sequentially per year', function () {
    ($this->order)();
    $second = ($this->order)(['items' => [$this->croissant->id => 1]]);

    expect($second->number)->toBe('CMD-2026-0002');
});

it('reuses the customer by e-mail and refreshes their details', function () {
    ($this->order)();
    ($this->order)(['name' => 'Camille M.', 'email' => 'CAMILLE@example.com', 'items' => [$this->croissant->id => 1]]);

    expect(Customer::query()->count())->toBe(1)
        ->and(Customer::query()->sole()->name)->toBe('Camille M.');
});

it('refuses more than the available stock for a same-day pickup', function () {
    ($this->order)(['items' => [$this->croissant->id => 11]]);
})->throws(OrderException::class, 'Il ne reste que 10 « Croissant » aujourd’hui.');

it('refuses a sold-out product', function () {
    ($this->order)(['items' => [$this->croissant->id => 10]]);
    ($this->order)(['items' => [$this->croissant->id => 1]]);
})->throws(OrderException::class, '« Croissant » est épuisé pour aujourd’hui.');

it('accepts a pre-order for a later day without touching today’s stock', function () {
    $order = ($this->order)(['pickup_slot_start' => '2026-12-10 08:00', 'items' => [$this->croissant->id => 15]]);

    expect($order->exists)->toBeTrue()
        ->and($this->croissant->fresh()->available_quantity)->toBe(10);
});

it('limits pre-orders', function () {
    ($this->order)(['pickup_slot_start' => '2026-12-10 08:00', 'items' => [$this->croissant->id => 21]]);
})->throws(OrderException::class, 'limité à 20 pièces');

it('refuses a past, too close, closed, off-grid or full slot', function (string $slot) {
    ($this->order)(['pickup_slot_start' => $slot, 'items' => [$this->croissant->id => 1]]);
})->throws(OrderException::class, 'Ce créneau n’est plus disponible.')->with([
    'past' => '2026-12-09 09:00',
    'within the 30 min lead time' => '2026-12-09 10:00',
    'outside opening hours' => '2026-12-09 20:00',
    'not on the 30 min grid' => '2026-12-09 12:10',
    'beyond the 7-day horizon' => '2026-12-17 12:00',
]);

it('refuses a slot that reached its capacity', function () {
    ($this->order)(['items' => [$this->croissant->id => 1]]);
    ($this->order)(['items' => [$this->croissant->id => 1]]);

    expect(fn () => ($this->order)(['items' => [$this->croissant->id => 1]]))
        ->toThrow(OrderException::class, 'Ce créneau n’est plus disponible.');
});

it('refuses a slot on a closure day', function () {
    Closure::query()->create(['date' => '2026-12-10', 'reason' => 'Inventaire']);

    expect(app(PickupSlotService::class)->slotsFor(Carbon::parse('2026-12-10')))->toBe([]);
    ($this->order)(['pickup_slot_start' => '2026-12-10 08:00']);
})->throws(OrderException::class);

it('lists only bookable slots, starting 30 minutes from now', function () {
    $days = app(PickupSlotService::class)->listAvailableDays();

    expect($days)->toHaveCount(7)
        ->and($days[0]['label'])->toBe('Aujourd’hui')
        ->and($days[0]['slots'][0]['start'])->toBe('2026-12-09 10:30')
        ->and($days[0]['slots'][0]['remaining'])->toBe(2)
        ->and(collect($days[0]['slots'])->last()['label'])->toBe('19h00 – 19h30');
});

it('walks through the status flow and gives the stock back on cancellation', function () {
    $order = ($this->order)();
    expect($this->croissant->fresh()->available_quantity)->toBe(7);

    $order = $this->service->advanceOrder($order);
    expect($order->status)->toBe(OrderStatus::Confirmed);

    $this->service->cancelOrder($order);
    expect($order->fresh()->status)->toBe(OrderStatus::Cancelled)
        ->and($this->croissant->fresh()->available_quantity)->toBe(10);
});

it('rejects transitions outside the flow', function () {
    $order = Order::factory()->status(OrderStatus::Collected)->create();

    $this->service->changeStatus($order, OrderStatus::New);
})->throws(OrderException::class, 'Impossible de passer une commande « Retirée » à « Nouvelle ».');

it('only deletes cancelled orders', function () {
    $order = ($this->order)();

    expect(fn () => $this->service->deleteOrder($order->id))->toThrow(OrderException::class);

    $this->service->cancelOrder($order);
    $this->service->deleteOrder($order->id);

    expect(Order::query()->count())->toBe(0);
});

it('rejects an empty cart and inactive products', function () {
    expect(fn () => ($this->order)(['items' => []]))->toThrow(OrderException::class, 'Votre panier est vide.');

    $this->croissant->update(['is_active' => false]);
    expect(fn () => ($this->order)())->toThrow(OrderException::class, 'n’est plus proposé');
});
