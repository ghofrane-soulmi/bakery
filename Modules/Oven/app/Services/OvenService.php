<?php

namespace Modules\Oven\Services;

use Modules\Catalog\Models\Product;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Models\Batch;

/** Read model of "En direct du four", shared by the LiveOven component and GET /api/oven. */
class OvenService
{
    /**
     * @return array{
     *     baking: array<int, array<string, mixed>>,
     *     recent: array<int, array<string, mixed>>,
     *     showcase: array<int, array<string, mixed>>,
     *     baking_count: int,
     *     generated_at: string
     * }
     */
    public function getOvenState(int $recentLimit = 6): array
    {
        $baking = Batch::query()
            ->status(BatchStatus::Baking)
            ->with('product.media')
            ->orderBy('ready_at')
            ->get();

        $recent = Batch::query()
            ->status(BatchStatus::Ready, BatchStatus::SoldOut)
            ->where('ready_at', '>=', today())
            ->with('product.media')
            ->orderByDesc('ready_at')
            ->limit($recentLimit)
            ->get();

        $showcase = Product::query()
            ->active()
            ->where('available_quantity', '>', 0)
            ->orderByDesc('available_quantity')
            ->get(['id', 'name', 'slug', 'available_quantity']);

        return [
            'baking' => $baking->map(fn (Batch $b) => $this->present($b))->all(),
            'recent' => $recent->map(fn (Batch $b) => $this->present($b))->all(),
            'showcase' => $showcase->map(fn (Product $p) => [
                'id' => $p->hashid,
                'name' => $p->name,
                'slug' => $p->slug,
                'available_quantity' => $p->available_quantity,
            ])->all(),
            'baking_count' => $baking->count(),
            'generated_at' => now()->toIso8601String(),
        ];
    }

    public function countBaking(): int
    {
        return Batch::query()->status(BatchStatus::Baking)->count();
    }

    /** @return array<string, mixed> */
    private function present(Batch $batch): array
    {
        return [
            ...$batch->toBroadcast(),
            'image' => $batch->product->coverUrl('card'),
            'price' => (float) $batch->product->price,
        ];
    }
}
