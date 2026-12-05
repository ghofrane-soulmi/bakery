<?php

use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Modules\Catalog\Models\Product;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Models\Order;
use Modules\Order\Models\PickupSlot;
use Modules\User\Models\User;

beforeEach(function () {
    Mail::fake();
    $this->order = Order::factory()->create();
});

it('requires authentication', function () {
    $this->getJson(route('api.order.orders.index'))
        ->assertUnauthorized()
        ->assertExactJson(['success' => false, 'message' => 'Authentification requise.', 'data' => null, 'errors' => null]);
});

it('lists orders in the ApiResponse envelope with hashids', function () {
    Sanctum::actingAs(User::factory()->staff()->create());

    $this->getJson(route('api.order.orders.index'))
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.meta.total', 1)
        ->assertJsonPath('data.items.0.id', $this->order->hashid)
        ->assertJsonPath('data.items.0.number', $this->order->number);
});

it('shows an order by hashid and 404s on an unknown one', function () {
    Sanctum::actingAs(User::factory()->baker()->create());

    $this->getJson(route('api.order.orders.show', $this->order->hashid))
        ->assertOk()
        ->assertJsonPath('data.status', 'new');

    $this->getJson(route('api.order.orders.show', 'nope'))
        ->assertNotFound()
        ->assertJsonPath('success', false);
});

it('lets staff move an order along the flow', function () {
    Sanctum::actingAs(User::factory()->staff()->create());

    $this->putJson(route('api.order.orders.update', $this->order->hashid), ['status' => 'confirmed'])
        ->assertOk()
        ->assertJsonPath('data.status', 'confirmed');

    $this->putJson(route('api.order.orders.update', $this->order->hashid), ['status' => 'new'])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Impossible de passer une commande « Confirmée » à « Nouvelle ».');
});

it('forbids bakers from changing orders', function () {
    Sanctum::actingAs(User::factory()->baker()->create());

    $this->putJson(route('api.order.orders.update', $this->order->hashid), ['status' => 'confirmed'])
        ->assertForbidden()
        ->assertJsonPath('success', false);
});

it('validates order creation through the envelope', function () {
    Sanctum::actingAs(User::factory()->staff()->create());

    $this->postJson(route('api.order.orders.create'), ['name' => ''])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonStructure(['errors' => ['name', 'email', 'phone', 'pickup_slot_start', 'items']]);
});

it('creates a phone order for a later day', function () {
    Sanctum::actingAs(User::factory()->staff()->create());
    foreach (range(0, 6) as $weekday) {
        PickupSlot::query()->create(['weekday' => $weekday, 'opens_at' => '07:00', 'closes_at' => '19:30']);
    }
    $product = Product::factory()->create();

    $this->postJson(route('api.order.orders.create'), [
        'name' => 'Client Téléphone',
        'email' => 'tel@example.com',
        'phone' => '04 78 00 00 00',
        'pickup_slot_start' => now()->addDay()->setTime(9, 0)->format('Y-m-d H:i'),
        'items' => [$product->id => 2],
    ])->assertCreated()->assertJsonPath('data.items.0.quantity', 2);
});

it('only lets admins delete cancelled orders', function () {
    Sanctum::actingAs(User::factory()->staff()->create());
    $this->deleteJson(route('api.order.orders.delete', $this->order->hashid))->assertForbidden();

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->deleteJson(route('api.order.orders.delete', $this->order->hashid))
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Seule une commande annulée peut être supprimée.');

    $this->order->update(['status' => OrderStatus::Cancelled]);
    $this->deleteJson(route('api.order.orders.delete', $this->order->hashid))->assertOk();
});
