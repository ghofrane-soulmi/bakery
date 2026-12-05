<?php

use Livewire\Livewire;
use Modules\Catalog\Filament\Resources\Products\Pages\CreateProduct;
use Modules\Catalog\Filament\Resources\Products\Pages\ListProducts;
use Modules\Catalog\Filament\Resources\Products\ProductResource;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;
use Modules\User\Models\User;

it('lets an admin create a product through the service, with allergens and a unique slug', function () {
    $this->actingAs(User::factory()->admin()->create());
    $category = Category::query()->create(['name' => 'Viennoiseries', 'slug' => 'viennoiseries']);
    Product::factory()->create(['slug' => 'croissant']);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => 'Croissant',
            'slug' => 'croissant',
            'category_id' => $category->id,
            'price' => 1.40,
            'baking_minutes' => 18,
            'allergens' => ['gluten', 'milk', 'eggs'],
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasFormErrors(['slug' => 'unique']);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'name' => 'Croissant pur beurre',
            'slug' => 'croissant-pur-beurre',
            'category_id' => $category->id,
            'price' => 1.40,
            'baking_minutes' => 18,
            'allergens' => ['gluten', 'milk', 'eggs'],
            'is_active' => true,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::query()->where('slug', 'croissant-pur-beurre')->firstOrFail();

    expect($product->allergens)->toBe(['gluten', 'milk', 'eggs'])
        ->and($product->available_quantity)->toBe(0);
});

it('shows the catalog read-only to the baker', function () {
    $this->actingAs(User::factory()->baker()->create());

    $this->get(ProductResource::getUrl('index'))->assertOk();
    $this->get(ProductResource::getUrl('create'))->assertForbidden();

    Livewire::test(ListProducts::class)->assertActionHidden('create');
});
