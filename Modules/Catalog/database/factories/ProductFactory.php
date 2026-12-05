<?php

namespace Modules\Catalog\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Catalog\Models\Category;
use Modules\Catalog\Models\Product;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        $name = ucfirst(fake()->unique()->words(2, true));

        return [
            'category_id' => fn () => Category::query()->create([
                'name' => $category = ucfirst(fake()->unique()->word()),
                'slug' => Str::slug($category).'-'.Str::lower(Str::random(4)),
            ])->id,
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(4)),
            'short_description' => fake()->sentence(),
            'price' => fake()->randomFloat(2, 1, 40),
            'baking_minutes' => fake()->numberBetween(12, 60),
            'available_quantity' => 0,
            'allergens' => ['gluten'],
            'is_featured' => false,
            'is_active' => true,
        ];
    }
}
