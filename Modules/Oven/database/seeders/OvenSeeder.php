<?php

namespace Modules\Oven\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\Models\Product;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Models\Batch;
use Modules\Oven\Services\StockService;
use Modules\User\Models\User;

/** Today's batches in every status so the live section is alive right after seeding. */
class OvenSeeder extends Seeder
{
    public function run(StockService $stock): void
    {
        $bakerId = User::query()->where('email', 'boulanger@atelier-doree.test')->value('id');
        $products = Product::query()->pluck('id', 'slug');

        $batches = [
            // slug, quantity, status, minutes ago it started (null = not started), remaining
            ['baguette-tradition', 60, BatchStatus::Ready, 70, 34],
            ['croissant-pur-beurre', 48, BatchStatus::Ready, 55, 3],
            ['pain-au-chocolat', 48, BatchStatus::Ready, 50, 21],
            ['pain-de-campagne', 12, BatchStatus::SoldOut, 120, 0],
            ['tarte-aux-fraises', 16, BatchStatus::Ready, 40, 9],
            ['eclair-au-chocolat', 20, BatchStatus::Ready, 45, 14],
            ['baguette-tradition', 60, BatchStatus::Baking, 9, null],
            ['pain-aux-raisins', 24, BatchStatus::Baking, 12, null],
            ['fougasse-aux-olives', 10, BatchStatus::Baking, 4, null],
            ['chausson-aux-pommes', 18, BatchStatus::Scheduled, null, null],
            ['flan-patissier', 4, BatchStatus::Scheduled, null, null],
        ];

        foreach ($batches as [$slug, $quantity, $status, $startedAgo, $remaining]) {
            $product = Product::query()->find($products[$slug] ?? null);

            if (! $product) {
                continue;
            }

            // Kept within today: seeded at 00:10, "started 70 minutes ago" must not land on yesterday.
            $startedAt = $startedAgo !== null ? now()->subMinutes($startedAgo)->max(today()) : null;
            $readyAt = $startedAt?->copy()->addMinutes($product->baking_minutes);
            if ($readyAt && in_array($status, [BatchStatus::Ready, BatchStatus::SoldOut], true)) {
                $readyAt = $readyAt->min(now());
            }

            Batch::query()->create([
                'product_id' => $product->id,
                'quantity' => $quantity,
                'remaining_quantity' => $remaining ?? $quantity,
                'status' => $status,
                'baking_minutes' => $product->baking_minutes,
                'started_at' => $startedAt,
                'ready_at' => $readyAt,
                'sold_out_at' => $status === BatchStatus::SoldOut ? $readyAt?->copy()->addMinutes(45) : null,
                'created_by' => $bakerId,
            ]);
        }

        $stock->refreshAll();
    }
}
