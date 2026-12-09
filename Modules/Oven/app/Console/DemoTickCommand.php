<?php

namespace Modules\Oven\Console;

use Illuminate\Console\Command;
use Modules\Catalog\Models\Product;
use Modules\Oven\Database\Seeders\OvenSeeder;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Models\Batch;
use Modules\Oven\Services\BatchService;
use Modules\User\Models\User;

/**
 * Public demo only (DEMO_MODE=true): nobody bakes on the hosted portfolio, so the oven runs itself.
 * Each run: today's batches exist, finished batches come out, the oven stays busy, the next ones are planned.
 * Every change goes through BatchService, so visitors get the same live broadcasts as in a real shop.
 */
class DemoTickCommand extends Command
{
    public const MAX_BAKING = 2;

    public const MIN_SCHEDULED = 2;

    protected $signature = 'oven:demo-tick';

    protected $description = 'Demo mode: keep the live oven moving (seed today, take out, start, plan).';

    public function handle(BatchService $batches): int
    {
        if (! config('app.demo')) {
            $this->components->warn('DEMO_MODE is off: nothing to do.');

            return self::SUCCESS;
        }

        if (! Batch::query()->today()->exists()) {
            $this->call('db:seed', ['--class' => OvenSeeder::class, '--force' => true]);
        }

        $done = Batch::query()->where('status', BatchStatus::Baking)->where('ready_at', '<=', now())->pluck('id');
        $done->each(fn (int $id) => $batches->markReady($id));

        $baking = Batch::query()->where('status', BatchStatus::Baking)->count();
        $started = Batch::query()->today()->where('status', BatchStatus::Scheduled)
            ->oldest('id')->limit(max(0, self::MAX_BAKING - $baking))->pluck('id');
        $started->each(fn (int $id) => $batches->startBaking($id));

        $missing = self::MIN_SCHEDULED - Batch::query()->today()->where('status', BatchStatus::Scheduled)->count();
        $bakerId = User::query()->where('email', 'boulanger@atelier-doree.test')->value('id');

        for ($i = 0; $i < $missing; $i++) {
            $product = Product::query()->active()->inRandomOrder()->first();

            if ($product) {
                $batches->createBatch(['product_id' => $product->id, 'quantity' => random_int(2, 8) * 6], $bakerId);
            }
        }

        $this->components->info(sprintf('Out of the oven: %d · put in: %d · planned: %d', $done->count(), $started->count(), max(0, $missing)));

        return self::SUCCESS;
    }
}
