<?php

use Illuminate\Support\Facades\Event;
use Livewire\Livewire;
use Modules\Oven\Events\StockUpdated;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Events\OrderPlaced;
use Modules\Order\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Order\Filament\Resources\Orders\Pages\ViewOrder;
use Modules\Order\Listeners\NotifyTeamOfNewOrder;
use Modules\Order\Models\Order;
use Modules\User\Models\User;

beforeEach(function () {
    Event::fake([StockUpdated::class]);
    $this->today = Order::factory()->create(['pickup_slot_start' => today()->setTime(18, 0)]);
    $this->tomorrow = Order::factory()->create(['pickup_slot_start' => today()->addDay()->setTime(9, 0)]);
});

it('lists today’s orders by default', function () {
    $this->actingAs(User::factory()->staff()->create());

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$this->today])
        ->assertCanNotSeeTableRecords([$this->tomorrow]);
});

it('moves an order along in one click and cancels it', function () {
    $this->actingAs(User::factory()->staff()->create());

    Livewire::test(ListOrders::class)
        ->callTableAction('advance', $this->today)
        ->assertNotified();
    expect($this->today->fresh()->status)->toBe(OrderStatus::Confirmed);

    Livewire::test(ListOrders::class)->callTableAction('cancel', $this->today);
    expect($this->today->fresh()->status)->toBe(OrderStatus::Cancelled);
});

it('hides order actions from bakers', function () {
    $this->actingAs(User::factory()->baker()->create());

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$this->today])
        ->assertTableActionHidden('advance', $this->today);
});

it('shows the order detail page', function () {
    $this->actingAs(User::factory()->admin()->create());

    Livewire::test(ViewOrder::class, ['record' => $this->today->number])
        ->assertSee($this->today->number)
        ->assertSee($this->today->customer->phone);
});

it('rings the bell of sales staff and admins on a new order', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $baker = User::factory()->baker()->create();

    (new NotifyTeamOfNewOrder)->handle(new OrderPlaced($this->today));

    expect($admin->notifications()->count())->toBe(1)
        ->and($staff->notifications()->count())->toBe(1)
        ->and($baker->notifications()->count())->toBe(0)
        ->and($admin->notifications()->first()->data['title'])->toBe("Nouvelle commande {$this->today->number}");
});

it('wires the listener to the event', function () {
    Event::fake([OrderPlaced::class]);

    Event::assertListening(OrderPlaced::class, NotifyTeamOfNewOrder::class);
});
