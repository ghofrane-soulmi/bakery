<?php

namespace Modules\Order\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Catalog\Models\Product;
use Modules\Order\Services\CartService;

/** The /cart page: quantities capped by live stock, refreshed when the oven broadcasts new stock. */
class Cart extends Component
{
    public function increment(string $product): void
    {
        $this->change($product, +1);
    }

    public function decrement(string $product): void
    {
        $this->change($product, -1);
    }

    public function remove(string $product): void
    {
        if ($model = Product::findByHashid($product)) {
            app(CartService::class)->remove($model->id);
        }
        $this->dispatch('cart-updated');
    }

    #[On('echo:oven,.stock.updated')]
    #[On('oven-refresh')]
    public function refreshStock(): void
    {
        // Re-render: lines() reads fresh stock and flags lines above it.
    }

    private function change(string $product, int $delta): void
    {
        $cart = app(CartService::class);
        $model = Product::findByHashid($product);

        if ($model) {
            $cart->update($model, ($cart->items()[$model->id] ?? 0) + $delta);
        }

        $this->dispatch('cart-updated');
    }

    public function render(): View
    {
        $cart = app(CartService::class);
        $lines = $cart->lines();

        return view('order::livewire.cart', [
            'lines' => $lines,
            'total' => round($lines->sum('subtotal'), 2),
            'overStock' => $lines->contains(fn (array $line) => $line['quantity'] > $line['max']),
        ]);
    }
}
