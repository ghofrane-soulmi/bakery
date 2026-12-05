<?php

namespace Modules\Oven\Filament\Pages;

use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Exceptions\InvalidBatchTransition;
use Modules\Oven\Models\Batch;
use Modules\Oven\Services\BatchService;
use UnitEnum;

/** Full-screen "kitchen" view: one big card per batch with one-tap actions, for a tablet next to the oven. */
class OvenMode extends Page
{
    protected string $view = 'oven::filament.oven-mode';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDeviceTablet;

    protected static string|UnitEnum|null $navigationGroup = 'Production';

    protected static ?string $navigationLabel = 'Mode four';

    protected static ?string $title = 'Mode four';

    protected static ?string $slug = 'mode-four';

    protected static ?int $navigationSort = 2;

    protected Width|string|null $maxContentWidth = Width::Full;

    public static function canAccess(): bool
    {
        return Gate::allows('operate', Batch::class);
    }

    /** @return Collection<string, Collection<int, Batch>> */
    #[Computed]
    public function columns(): Collection
    {
        $batches = Batch::query()
            ->today()
            ->with('product')
            ->orderByRaw('ready_at is null, ready_at')
            ->orderBy('created_at')
            ->get()
            ->groupBy(fn (Batch $b) => $b->status->value);

        return collect([BatchStatus::Scheduled, BatchStatus::Baking, BatchStatus::Ready])
            ->mapWithKeys(fn (BatchStatus $s) => [$s->value => $batches->get($s->value, collect())]);
    }

    public function start(int $id): void
    {
        $this->run(fn (BatchService $s) => $s->startBaking($id), 'Cuisson lancée');
    }

    public function ready(int $id): void
    {
        $this->run(fn (BatchService $s) => $s->markReady($id), 'Fournée prête');
    }

    public function adjust(int $id, int $delta): void
    {
        $this->run(fn (BatchService $s) => $s->adjustQuantity($id, $delta > 0 ? 1 : -1));
    }

    public function soldOut(int $id): void
    {
        $this->run(fn (BatchService $s) => $s->markSoldOut($id), 'Marquée épuisée');
    }

    private function run(\Closure $operation, ?string $success = null): void
    {
        Gate::authorize('operate', Batch::class);

        try {
            $batch = $operation(app(BatchService::class));

            if ($success) {
                Notification::make()->title("{$success} : {$batch->product->name}")->success()->send();
            }
        } catch (InvalidBatchTransition $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }

        unset($this->columns);
    }
}
