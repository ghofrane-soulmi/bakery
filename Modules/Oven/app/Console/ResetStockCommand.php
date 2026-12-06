<?php

namespace Modules\Oven\Console;

use Illuminate\Console\Command;
use Modules\Oven\Services\StockService;

/** Yesterday's bread is not sold as fresh: recompute every cached quantity from today's batches. */
class ResetStockCommand extends Command
{
    protected $signature = 'oven:reset-stock';

    protected $description = 'Recompute products.available_quantity from today’s ready batches (run nightly).';

    public function handle(StockService $stock): int
    {
        $stock->refreshAll();

        $this->components->info('Stock recomputed from today’s batches.');

        return self::SUCCESS;
    }
}
