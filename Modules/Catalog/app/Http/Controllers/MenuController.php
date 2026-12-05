<?php

namespace Modules\Catalog\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;

class MenuController extends Controller
{
    /** GET /menu and /menu/{category} — the ProductCatalog Livewire component does the filtering. */
    public function handleListProducts(?Category $category = null): View
    {
        abort_if($category && ! $category->is_active, 404);

        return view('catalog::pages.menu', ['category' => $category]);
    }

    /** GET /products/{product} */
    public function handleGetProduct(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['category', 'media']);

        return view('catalog::pages.product', [
            'product' => $product,
            'related' => Product::query()
                ->active()
                ->whereBelongsTo($product->category)
                ->whereKeyNot($product->id)
                ->with('media')
                ->inRandomOrder()
                ->limit(3)
                ->get(),
        ]);
    }
}
