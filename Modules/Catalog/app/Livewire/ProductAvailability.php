<?php

namespace Modules\Catalog\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Modules\Catalog\Models\Product;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Models\Batch;

/** Live availability block of a product page: stock, current batch in the oven, "Me prévenir". */
class ProductAvailability extends Component
{
    #[Locked]
    public int $productId;

    public function mount(Product $product): void
    {
        $this->productId = $product->id;
    }

    #[On('echo:oven,.stock.updated')]
    #[On('echo:oven,.batch.status-changed')]
    #[On('oven-refresh')]
    public function refreshAvailability(): void
    {
        // Re-render with fresh data.
    }

    public function render(): View
    {
        $product = Product::query()->findOrFail($this->productId);

        return view('catalog::livewire.product-availability', [
            'product' => $product,
            'baking' => Batch::query()
                ->where('product_id', $product->id)
                ->status(BatchStatus::Baking)
                ->orderBy('ready_at')
                ->first(),
            'lastOut' => Batch::query()
                ->where('product_id', $product->id)
                ->status(BatchStatus::Ready, BatchStatus::SoldOut)
                ->where('ready_at', '>=', today())
                ->latest('ready_at')
                ->first(),
        ]);
    }
}
