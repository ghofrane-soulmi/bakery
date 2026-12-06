<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Modules\Catalog\Models\Product;
use Modules\Order\Livewire\Cart;
use Modules\Order\Livewire\CartButton;
use Modules\Order\Livewire\Checkout;
use Modules\Order\Models\Order;
use Modules\Order\Models\PickupSlot;
use Modules\Order\Services\CartService;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-12-09 10:00:00'));
    Mail::fake();
    foreach (range(0, 6) as $weekday) {
        PickupSlot::query()->create(['weekday' => $weekday, 'opens_at' => '07:00', 'closes_at' => '19:30', 'capacity' => 8]);
    }
    $this->croissant = Product::factory()->create(['name' => 'Croissant', 'price' => 1.40, 'available_quantity' => 3]);
});

afterEach(fn () => Carbon::setTestNow());

it('adds to the cart from a product hashid and caps at the live stock', function () {
    Livewire::test(CartButton::class)
        ->dispatch('cart-add', product: $this->croissant->hashid, quantity: 2)
        ->assertSet('count', 2)
        ->assertDispatched('toast', message: '2 × Croissant ajoutés au panier.')
        ->dispatch('cart-add', product: $this->croissant->hashid, quantity: 5)
        ->assertSet('count', 3)
        ->assertDispatched('toast', message: 'Il ne restait que 3 « Croissant » : panier ajusté.');

    expect(app(CartService::class)->items())->toBe([$this->croissant->id => 3]);
});

it('refuses sold-out and unknown products', function () {
    $soldOut = Product::factory()->create(['name' => 'Flan', 'available_quantity' => 0]);

    Livewire::test(CartButton::class)
        ->dispatch('cart-add', product: $soldOut->hashid)
        ->assertSet('count', 0)
        ->assertDispatched('toast', type: 'error')
        ->dispatch('cart-add', product: 'not-a-hashid')
        ->assertDispatched('toast', message: 'Ce produit n’est plus disponible.');
});

it('changes quantities on the cart page', function () {
    app(CartService::class)->add($this->croissant, 1);

    Livewire::test(Cart::class)
        ->assertSee('Croissant')
        ->call('increment', $this->croissant->hashid)
        ->call('increment', $this->croissant->hashid)
        ->call('increment', $this->croissant->hashid) // capped at 3
        ->assertSee('Tout le stock du moment est dans votre panier.')
        ->assertDispatched('cart-updated')
        ->call('remove', $this->croissant->hashid)
        ->assertSee('Votre panier est vide.');
});

it('warns when the stock dropped below the cart quantity', function () {
    app(CartService::class)->add($this->croissant, 3);
    $this->croissant->update(['available_quantity' => 1]);

    Livewire::test(Cart::class)->assertSee('Il n’en reste que 1 pour aujourd’hui');
});

it('places the order from the checkout and redirects to the signed confirmation', function () {
    app(CartService::class)->add($this->croissant, 2);

    $component = Livewire::test(Checkout::class)
        ->assertSet('date', '2026-12-09')
        ->assertSee('10h30 – 11h00')
        ->set('slot', '2026-12-10 08:00') // pre-order for tomorrow: no batch needed
        ->set('name', 'Camille Martin')
        ->set('email', 'camille@example.com')
        ->set('phone', '06 12 34 56 78')
        ->call('placeOrder')
        ->assertHasNoErrors();

    $order = Order::query()->sole();
    $component->assertRedirect(URL::signedRoute('order.orders.confirmation', $order));

    expect($order->items->sole()->quantity)->toBe(2)
        ->and(app(CartService::class)->count())->toBe(0);
});

it('validates the checkout form', function () {
    app(CartService::class)->add($this->croissant, 1);

    Livewire::test(Checkout::class)
        ->set('phone', 'abc')
        ->call('placeOrder')
        ->assertHasErrors(['slot' => 'required', 'name' => 'required', 'email' => 'required', 'phone' => 'regex']);

    expect(Order::query()->count())->toBe(0);
});

it('shows stock errors from the service without losing the form', function () {
    app(CartService::class)->add($this->croissant, 3); // same day, but no batch → real stock is 0

    Livewire::test(Checkout::class)
        ->set('slot', '2026-12-09 12:00')
        ->set('name', 'Camille')
        ->set('email', 'camille@example.com')
        ->set('phone', '0612345678')
        ->call('placeOrder')
        ->assertHasErrors('order')
        ->assertSee('« Croissant » est épuisé pour aujourd’hui.')
        ->assertSet('name', 'Camille');
});

it('protects the confirmation page with a signature', function () {
    $order = Order::factory()->create();

    $this->get(route('order.orders.confirmation', $order))->assertForbidden();
    $this->get(URL::signedRoute('order.orders.confirmation', $order))->assertOk()->assertSee($order->number);
});

it('serves the cart and checkout pages', function () {
    $this->get(route('order.cart.show'))->assertOk()->assertSee('Votre panier');
    $this->get(route('order.checkout.show'))->assertOk()->assertSee('Réserver un créneau');
});
