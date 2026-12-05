<?php

namespace Modules\Catalog\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Catalog\Services\CategoryService;

/** The menu: products grouped by category, filterable without reload (state kept in the URL). */
class ProductCatalog extends Component
{
    #[Url(as: 'categorie', except: '')]
    public string $category = '';

    #[Url(as: 'dispo', except: false)]
    public bool $availableOnly = false;

    public function mount(?string $initialCategory = null): void
    {
        $this->category = $initialCategory ?? $this->category;
    }

    public function selectCategory(string $slug): void
    {
        $this->category = $this->category === $slug ? '' : $slug;
    }

    /** @return Collection<int, Category> */
    #[Computed]
    public function categories(): Collection
    {
        return app(CategoryService::class)->listCategories();
    }

    /** @return Collection<int, Category> categories with their filtered products */
    #[Computed]
    public function sections(): Collection
    {
        $products = Product::query()
            ->active()
            ->with(['media', 'category'])
            ->when($this->category !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $this->category)))
            ->when($this->availableOnly, fn ($q) => $q->where('available_quantity', '>', 0))
            ->orderByDesc('is_featured')
            ->orderBy('name')
            ->get()
            ->groupBy('category_id');

        return $this->categories
            ->filter(fn (Category $c) => $products->has($c->id))
            ->map(fn (Category $c) => ['category' => $c, 'products' => $products->get($c->id)])
            ->values();
    }

    public function render(): View
    {
        return view('catalog::livewire.product-catalog');
    }
}
