<?php

namespace Modules\Order\Services;

use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Modules\Catalog\Models\Product;

/**
 * Session cart: [product_id => quantity]. Quantities are capped by the live stock
 * (the final check happens under lock when the order is placed).
 */
class CartService
{
    public const SESSION_KEY = 'cart.items';

    public function __construct(private readonly Session $session) {}

    /** @return array<int, int> */
    public function items(): array
    {
        return $this->session->get(self::SESSION_KEY, []);
    }

    /**
     * Lines with fresh product data. Products that disappeared or went inactive are dropped.
     *
     * @return Collection<int, array{product: Product, quantity: int, max: int, subtotal: float}>
     */
    public function lines(): Collection
    {
        $items = $this->items();

        if ($items === []) {
            return collect();
        }

        $products = Product::query()->active()->with('media')->findMany(array_keys($items))->keyBy('id');

        return collect($items)
            ->filter(fn (int $qty, int $id) => $products->has($id))
            ->map(fn (int $qty, int $id) => [
                'product' => $products[$id],
                'quantity' => $qty,
                'max' => $this->maxFor($products[$id]),
                'subtotal' => round($qty * (float) $products[$id]->price, 2),
            ])
            ->values();
    }

    /** Adds to the cart and returns the quantity actually in the cart for that product. */
    public function add(Product $product, int $quantity = 1): int
    {
        return $this->update($product, ($this->items()[$product->id] ?? 0) + $quantity);
    }

    /** Sets a quantity (capped by the stock). Zero removes the line. */
    public function update(Product $product, int $quantity): int
    {
        $items = $this->items();
        $quantity = min(max(0, $quantity), $this->maxFor($product));

        if ($quantity === 0) {
            unset($items[$product->id]);
        } else {
            $items[$product->id] = $quantity;
        }

        $this->session->put(self::SESSION_KEY, $items);

        return $quantity;
    }

    public function remove(int $productId): void
    {
        $items = $this->items();
        unset($items[$productId]);
        $this->session->put(self::SESSION_KEY, $items);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }

    public function count(): int
    {
        return array_sum($this->items());
    }

    public function total(): float
    {
        return round($this->lines()->sum('subtotal'), 2);
    }

    /** What a customer can put in the cart: today's stock (spec US-08). */
    public function maxFor(Product $product): int
    {
        return $product->is_active ? max(0, (int) $product->available_quantity) : 0;
    }
}
