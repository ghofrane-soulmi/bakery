<?php

use Livewire\Livewire;
use Modules\Catalog\Livewire\ProductAvailability;
use Modules\Catalog\Livewire\ProductCatalog;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\Oven\Models\Batch;

beforeEach(function () {
    $this->breads = Category::query()->create(['name' => 'Pains', 'slug' => 'pains', 'is_active' => true, 'position' => 1]);
    $this->pastries = Category::query()->create(['name' => 'Viennoiseries', 'slug' => 'viennoiseries', 'is_active' => true, 'position' => 2]);

    $this->baguette = Product::factory()->create(['category_id' => $this->breads->id, 'name' => 'Baguette tradition', 'slug' => 'baguette-tradition', 'available_quantity' => 12]);
    $this->croissant = Product::factory()->create(['category_id' => $this->pastries->id, 'name' => 'Croissant pur beurre', 'slug' => 'croissant', 'available_quantity' => 0]);
    $this->hidden = Product::factory()->create(['category_id' => $this->breads->id, 'name' => 'Pain retiré', 'slug' => 'pain-retire', 'is_active' => false]);
});

it('shows the menu with every active product', function () {
    $this->get(route('catalog.products.index'))
        ->assertOk()
        ->assertSee('Baguette tradition')
        ->assertSee('Croissant pur beurre')
        ->assertDontSee('Pain retiré');
});

it('preselects the category from the url', function () {
    $this->get(route('catalog.products.index', $this->pastries))
        ->assertOk()
        ->assertSee('Croissant pur beurre')
        ->assertDontSee('Baguette tradition');
});

it('returns 404 for an inactive category', function () {
    $this->breads->update(['is_active' => false]);

    $this->get(route('catalog.products.index', $this->breads))->assertNotFound();
});

it('filters by category and availability without reloading', function () {
    Livewire::test(ProductCatalog::class)
        ->call('selectCategory', 'pains')
        ->assertSee('Baguette tradition')
        ->assertDontSee('Croissant pur beurre')
        ->call('selectCategory', 'pains') // clicking again clears the filter
        ->assertSet('category', '')
        ->set('availableOnly', true)
        ->assertSee('Baguette tradition')
        ->assertDontSee('Croissant pur beurre');
});

it('shows a product page with allergens and related products', function () {
    Product::factory()->create(['category_id' => $this->breads->id, 'name' => 'Ficelle au seigle', 'slug' => 'ficelle']);

    $this->get(route('catalog.products.show', $this->baguette))
        ->assertOk()
        ->assertSee('Baguette tradition')
        ->assertSee('Gluten')
        ->assertSee('Vous aimerez aussi')
        ->assertSee('Ficelle au seigle');
});

it('hides inactive products', function () {
    $this->get(route('catalog.products.show', $this->hidden))->assertNotFound();
});

it('shows the batch in the oven on the product page', function () {
    Batch::factory()->baking()->create(['product_id' => $this->croissant->id, 'quantity' => 48]);

    Livewire::test(ProductAvailability::class, ['product' => $this->croissant])
        ->assertSee('Une fournée de 48 est au four.')
        ->assertSee('Me prévenir de la prochaine fournée');
});

it('serves the home page with featured products', function () {
    $this->baguette->update(['is_featured' => true]);

    $this->get(route('home'))->assertOk()->assertSee('Le pain se')->assertSee('Baguette tradition');
});
