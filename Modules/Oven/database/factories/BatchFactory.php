<?php

namespace Modules\Oven\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Catalog\Models\Product;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Models\Batch;

/**
 * @extends Factory<Batch>
 */
class BatchFactory extends Factory
{
    protected $model = Batch::class;

    public function definition(): array
    {
        $quantity = fake()->numberBetween(6, 40);

        return [
            'product_id' => Product::factory(),
            'quantity' => $quantity,
            'remaining_quantity' => fn (array $attributes) => $attributes['quantity'],
            'status' => BatchStatus::Scheduled,
            'baking_minutes' => 20,
        ];
    }

    public function baking(int $elapsedMinutes = 5): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BatchStatus::Baking,
            'started_at' => now()->subMinutes($elapsedMinutes),
            'ready_at' => now()->subMinutes($elapsedMinutes)->addMinutes($attributes['baking_minutes']),
        ]);
    }

    public function ready(?int $remaining = null): static
    {
        // remaining_quantity defaults to the (final) quantity through the definition closure.
        return $this->state(fn (array $attributes) => array_filter([
            'status' => BatchStatus::Ready,
            'started_at' => now()->subMinutes($attributes['baking_minutes'] + 10),
            // Never before midnight: a batch made "10 minutes ago" at 00:05 must still count as today's.
            'ready_at' => now()->subMinutes(10)->max(today()),
            'remaining_quantity' => $remaining,
        ], fn ($value) => $value !== null));
    }
}
