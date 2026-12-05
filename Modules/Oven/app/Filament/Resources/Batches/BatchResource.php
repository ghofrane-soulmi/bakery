<?php

namespace Modules\Oven\Filament\Resources\Batches;

use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Catalog\Models\Product;
use Modules\Oven\Enums\BatchStatus;
use Modules\Oven\Exceptions\InvalidBatchTransition;
use Modules\Oven\Filament\Resources\Batches\Pages\CreateBatch;
use Modules\Oven\Filament\Resources\Batches\Pages\ListBatches;
use Modules\Oven\Models\Batch;
use Modules\Oven\Services\BatchService;
use UnitEnum;

class BatchResource extends Resource
{
    protected static ?string $model = Batch::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static string|UnitEnum|null $navigationGroup = 'Production';

    protected static ?string $modelLabel = 'fournée';

    protected static ?string $pluralModelLabel = 'fournées';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $baking = Batch::query()->status(BatchStatus::Baking)->count();

        return $baking > 0 ? (string) $baking : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Fournées en cuisson';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Nouvelle fournée')
                ->columnSpanFull()
                ->columns(['default' => 1, 'md' => 3])
                ->schema([
                    Select::make('product_id')
                        ->label('Produit')
                        ->options(fn () => Product::query()->active()->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->required()
                        ->native(false)
                        ->live()
                        ->afterStateUpdated(fn (?string $state, Set $set) => $set('baking_minutes', Product::query()->find($state)?->baking_minutes))
                        ->rules([
                            fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                                if (! Product::query()->active()->whereKey($value)->exists()) {
                                    $fail('Ce produit n’est pas actif.');
                                }
                            },
                        ]),
                    TextInput::make('quantity')
                        ->label('Quantité')
                        ->integer()
                        ->minValue(1)
                        ->maxValue(500)
                        ->required()
                        ->default(12),
                    TextInput::make('baking_minutes')
                        ->label('Durée de cuisson')
                        ->integer()
                        ->minValue(5)
                        ->maxValue(180)
                        ->suffix('min')
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->defaultGroup(Group::make('status')->label('Statut')->getTitleFromRecordUsing(fn (Batch $record): string => $record->status->getLabel()))
            ->poll('15s')
            ->columns([
                TextColumn::make('product.name')->label('Produit')->searchable()->weight('medium'),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('remaining_quantity')
                    ->label('Restant')
                    ->formatStateUsing(fn (Batch $record): string => "{$record->remaining_quantity} / {$record->quantity}"),
                TextColumn::make('baking_minutes')->label('Cuisson')->suffix(' min'),
                TextColumn::make('started_at')->label('Lancée')->time('H:i')->placeholder('—'),
                TextColumn::make('ready_at')
                    ->label('Prête')
                    ->time('H:i')
                    ->placeholder('—')
                    ->description(fn (Batch $record): ?string => $record->status === BatchStatus::Baking ? 'prévue' : null),
                TextColumn::make('creator.name')->label('Par')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('today')
                    ->label('Aujourd’hui')
                    ->query(fn (Builder $query) => $query->today())
                    ->default(),
                SelectFilter::make('status')->label('Statut')->options(BatchStatus::class)->multiple(),
            ])
            ->recordActions([
                self::operation('start', 'Lancer la cuisson', Heroicon::OutlinedFire, 'warning', BatchStatus::Scheduled, fn (BatchService $s, Batch $b) => $s->startBaking($b->id)),
                self::operation('ready', 'Marquer prête', Heroicon::OutlinedCheckCircle, 'success', BatchStatus::Baking, fn (BatchService $s, Batch $b) => $s->markReady($b->id)),
                self::adjust('decrement', -1),
                self::adjust('increment', +1),
                ActionGroup::make([
                    self::operation('sold-out', 'Épuisé', Heroicon::OutlinedNoSymbol, 'danger', BatchStatus::Ready, fn (BatchService $s, Batch $b) => $s->markSoldOut($b->id))
                        ->requiresConfirmation(),
                    DeleteAction::make()
                        ->visible(fn (Batch $record): bool => $record->status === BatchStatus::Scheduled)
                        ->using(fn (Batch $record) => app(BatchService::class)->deleteBatch($record->id)),
                ]),
            ]);
    }

    /**
     * One-click lifecycle action shared by the table and the "Mode four" page.
     *
     * @param  Closure(BatchService, Batch): Batch  $operation
     */
    public static function operation(string $name, string $label, Heroicon $icon, string $color, BatchStatus $visibleOn, Closure $operation): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon($icon)
            ->color($color)
            ->button()
            ->size('sm')
            ->visible(fn (Batch $record): bool => $record->status === $visibleOn)
            ->authorize('operate')
            ->action(function (Batch $record) use ($operation, $label): void {
                try {
                    $operation(app(BatchService::class), $record);
                    Notification::make()->title("{$label} : {$record->product->name}")->success()->send();
                } catch (InvalidBatchTransition $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    private static function adjust(string $name, int $delta): Action
    {
        return Action::make($name)
            ->label($delta > 0 ? '+1' : '−1')
            ->tooltip($delta > 0 ? 'Ajouter une pièce' : 'Retirer une pièce')
            ->icon($delta > 0 ? Heroicon::Plus : Heroicon::Minus)
            ->iconButton()
            ->color('gray')
            ->authorize('operate')
            ->visible(fn (Batch $record): bool => $delta > 0 || $record->remaining_quantity > 0)
            ->action(fn (Batch $record) => app(BatchService::class)->adjustQuantity($record->id, $delta));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBatches::route('/'),
            'create' => CreateBatch::route('/create'),
        ];
    }
}
