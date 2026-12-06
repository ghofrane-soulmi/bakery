<?php

namespace Modules\Order\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Catalog\Models\Product;
use Modules\Order\Services\CartService;

/**
 * Header cart icon. It is also the single entry point for "add to cart": product cards and
 * product pages dispatch a browser event (`cart-add`) instead of each being a Livewire component.
 */
class CartButton extends Component
{
    public int $count = 0;

    public function mount(): void
    {
        $this->count = app(CartService::class)->count();
    }

    #[On('cart-add')]
    public function add(string $product, int $quantity = 1): void
    {
        $cart = app(CartService::class);
        $model = Product::findByHashid($product);

        if (! $model?->is_active) {
            $this->toast('Ce produit n’est plus disponible.', 'error');

            return;
        }

        $before = $cart->items()[$model->id] ?? 0;
        $after = $cart->add($model, max(1, $quantity));
        $this->count = $cart->count();

        match (true) {
            $after === 0 => $this->toast("« {$model->name} » est épuisé pour aujourd’hui.", 'error'),
            $after === $before => $this->toast("Vous avez déjà tout le stock de « {$model->name} » dans votre panier.", 'error'),
            $after - $before < $quantity => $this->toast("Il ne restait que {$after} « {$model->name} » : panier ajusté."),
            default => $this->toast(($after - $before)." × {$model->name} ajouté".($after - $before > 1 ? 's' : '').' au panier.'),
        };
    }

    #[On('cart-updated')]
    public function refreshCount(): void
    {
        $this->count = app(CartService::class)->count();
    }

    private function toast(string $message, string $type = 'success'): void
    {
        $this->dispatch('toast', message: $message, type: $type, action: $type === 'success' ? route('order.cart.show') : null);
    }

    public function render(): View
    {
        return view('order::livewire.cart-button');
    }
}
