<?php

namespace Modules\Order\Filament\Resources\Orders;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Order\Enums\OrderStatus;
use Modules\Order\Exceptions\OrderException;
use Modules\Order\Filament\Resources\Orders\Pages\ListOrders;
use Modules\Order\Filament\Resources\Orders\Pages\ViewOrder;
use Modules\Order\Models\Order;
use Modules\Order\Services\OrderService;
use UnitEnum;

/** US-12: today's orders by pickup slot, status changed in one click (logic in OrderService). */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Ventes';

    protected static ?string $modelLabel = 'commande';

    protected static ?string $pluralModelLabel = 'commandes';

    protected static ?string $recordTitleAttribute = 'number';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $new = Order::query()->where('status', OrderStatus::New)->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'info';
    }

    public static function getNavigationBadgeTooltip(): string
    {
        return 'Commandes à confirmer';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make('Commande')->columnSpan(['lg' => 2])->columns(2)->schema([
                    TextEntry::make('number')->label('Numéro')->weight('bold')->copyable(),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('pickup_slot_start')->label('Retrait')->formatStateUsing(fn ($state, Order $record) => $record->pickupLabel()),
                    TextEntry::make('total')->label('Total')->money('EUR', locale: 'fr'),
                    TextEntry::make('notes')->label('Précision du client')->placeholder('—')->columnSpanFull(),
                    RepeatableEntry::make('items')->label('Articles')->columnSpanFull()->columns(3)->schema([
                        TextEntry::make('product.name')->label('Produit'),
                        TextEntry::make('quantity')->label('Quantité'),
                        TextEntry::make('unit_price')->label('Prix unitaire')->money('EUR', locale: 'fr'),
                    ]),
                ]),
                Section::make('Client')->columnSpan(1)->schema([
                    TextEntry::make('customer.name')->label('Nom'),
                    TextEntry::make('customer.phone')->label('Téléphone')->url(fn (Order $record) => 'tel:'.preg_replace('/\s+/', '', $record->customer->phone)),
                    TextEntry::make('customer.email')->label('E-mail')->url(fn (Order $record) => 'mailto:'.$record->customer->email),
                    TextEntry::make('created_at')->label('Passée le')->dateTime('d/m/Y H:i'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['customer', 'items.product']))
            ->defaultSort('pickup_slot_start')
            ->defaultGroup(
                Group::make('pickup_slot_start')
                    ->label('Créneau')
                    ->getTitleFromRecordUsing(fn (Order $record): string => $record->pickupLabel())
                    ->collapsible()
            )
            ->poll('15s')
            ->columns([
                TextColumn::make('number')->label('N°')->searchable()->weight('medium'),
                TextColumn::make('customer.name')
                    ->label('Client')
                    ->searchable()
                    ->description(fn (Order $record): string => $record->customer->phone),
                TextColumn::make('items_summary')
                    ->label('Articles')
                    ->state(fn (Order $record): string => $record->items->sum('quantity').' pièce'.($record->items->sum('quantity') > 1 ? 's' : ''))
                    ->tooltip(fn (Order $record): string => $record->items->map(fn ($i) => "{$i->quantity} × {$i->product->name}")->join("\n")),
                TextColumn::make('total')->label('Total')->money('EUR', locale: 'fr'),
                TextColumn::make('status')->label('Statut')->badge(),
                TextColumn::make('notes')->label('Note')->limit(30)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Filter::make('today')
                    ->label('Retrait aujourd’hui')
                    ->query(fn (Builder $query) => $query->forPickupOn(today()))
                    ->default(),
                SelectFilter::make('status')->label('Statut')->options(OrderStatus::class)->multiple(),
            ])
            ->recordActions([
                self::advanceAction(),
                ActionGroup::make([
                    ViewAction::make(),
                    self::cancelAction(),
                ]),
            ]);
    }

    /** One click to the next step: Confirmer → Prête → Retirée. */
    public static function advanceAction(): Action
    {
        return Action::make('advance')
            ->label(fn (Order $record): string => match ($record->status->next()) {
                OrderStatus::Confirmed => 'Confirmer',
                OrderStatus::Ready => 'Prête',
                OrderStatus::Collected => 'Retirée',
                default => '',
            })
            ->icon(fn (Order $record) => $record->status->next()?->getIcon())
            ->color(fn (Order $record) => $record->status->next()?->getColor() ?? 'gray')
            ->button()
            ->size('sm')
            ->visible(fn (Order $record): bool => $record->status->next() !== null)
            ->authorize('update')
            ->action(fn (Order $record) => self::run(fn (OrderService $s) => $s->advanceOrder($record), $record));
    }

    public static function cancelAction(): Action
    {
        return Action::make('cancel')
            ->label('Annuler')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Les produits réservés retournent en vitrine.')
            ->visible(fn (Order $record): bool => $record->status->isOpen())
            ->authorize('update')
            ->action(fn (Order $record) => self::run(fn (OrderService $s) => $s->cancelOrder($record), $record));
    }

    /** @param \Closure(OrderService): Order $operation */
    private static function run(\Closure $operation, Order $record): void
    {
        try {
            $order = $operation(app(OrderService::class));
            Notification::make()->title("{$order->number} : {$order->status->getLabel()}")->success()->send();
        } catch (OrderException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
        }
    }

    public static function canCreate(): bool
    {
        return false; // public checkout or the API; the counter does not type orders here.
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
