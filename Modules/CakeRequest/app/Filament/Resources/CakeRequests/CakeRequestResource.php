<?php

namespace Modules\CakeRequest\Filament\Resources\CakeRequests;

use BackedEnum;
use DomainException;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\CakeRequest\Enums\CakeRequestStatus;
use Modules\CakeRequest\Filament\Resources\CakeRequests\Pages\ListCakeRequests;
use Modules\CakeRequest\Filament\Resources\CakeRequests\Pages\ViewCakeRequest;
use Modules\CakeRequest\Models\CakeRequest;
use Modules\CakeRequest\Services\CakeRequestService;
use UnitEnum;

class CakeRequestResource extends Resource
{
    protected static ?string $model = CakeRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    protected static string|UnitEnum|null $navigationGroup = 'Ventes';

    protected static ?string $modelLabel = 'demande de gâteau';

    protected static ?string $pluralModelLabel = 'gâteaux sur mesure';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $new = CakeRequest::query()->where('status', CakeRequestStatus::New)->count();

        return $new > 0 ? (string) $new : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])->columnSpanFull()->schema([
                Section::make('Demande')->columnSpan(['lg' => 2])->columns(2)->schema([
                    TextEntry::make('occasion')->label('Occasion')->weight('bold'),
                    TextEntry::make('status')->label('Statut')->badge(),
                    TextEntry::make('servings')->label('Parts'),
                    TextEntry::make('desired_date')->label('Pour le')->date('l j F Y'),
                    TextEntry::make('budget')->label('Budget')->money('EUR', locale: 'fr')->placeholder('Non précisé'),
                    TextEntry::make('flavors')->label('Saveurs')->placeholder('—'),
                    TextEntry::make('admin_notes')->label('Notes internes')->placeholder('—')->columnSpanFull(),
                    ImageEntry::make('reference_image')
                        ->label('Photo d’inspiration')
                        ->state(fn (CakeRequest $record) => $record->referenceImageUrl())
                        ->imageHeight(280)
                        ->visible(fn (CakeRequest $record) => filled($record->reference_image))
                        ->columnSpanFull(),
                ]),
                Section::make('Client')->columnSpan(1)->schema([
                    TextEntry::make('customer.name')->label('Nom'),
                    TextEntry::make('customer.phone')->label('Téléphone')->url(fn (CakeRequest $r) => 'tel:'.preg_replace('/\s+/', '', $r->customer->phone)),
                    TextEntry::make('customer.email')->label('E-mail')->url(fn (CakeRequest $r) => 'mailto:'.$r->customer->email),
                    TextEntry::make('created_at')->label('Reçue le')->dateTime('d/m/Y H:i'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('customer'))
            ->defaultSort('desired_date')
            ->poll('30s')
            ->columns([
                TextColumn::make('desired_date')->label('Pour le')->date('D j M')->sortable()
                    ->description(fn (CakeRequest $r) => $r->desired_date->isPast() ? 'passée' : 'dans '.(int) today()->diffInDays($r->desired_date).' j'),
                TextColumn::make('occasion')->label('Occasion')->searchable()->weight('medium')
                    ->description(fn (CakeRequest $r) => "{$r->servings} parts"),
                TextColumn::make('customer.name')->label('Client')->searchable()->description(fn (CakeRequest $r) => $r->customer->phone),
                TextColumn::make('budget')->label('Budget')->money('EUR', locale: 'fr')->placeholder('—'),
                TextColumn::make('reference_image')->label('Photo')->formatStateUsing(fn ($state) => $state ? 'Oui' : '')->placeholder('—'),
                TextColumn::make('status')->label('Statut')->badge(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Statut')->options(CakeRequestStatus::class)->multiple()
                    ->default([CakeRequestStatus::New->value, CakeRequestStatus::Quoted->value, CakeRequestStatus::Accepted->value]),
            ])
            ->recordActions([
                self::statusAction(),
                ActionGroup::make([
                    ViewAction::make(),
                    DeleteAction::make()->using(fn (CakeRequest $record) => app(CakeRequestService::class)->deleteRequest($record->id)),
                ]),
            ]);
    }

    public static function statusAction(): Action
    {
        return Action::make('status')
            ->label('Faire avancer')
            ->icon(Heroicon::OutlinedArrowRightCircle)
            ->button()
            ->size('sm')
            ->visible(fn (CakeRequest $record) => $record->status->nextOptions() !== [])
            ->authorize('update')
            ->schema(fn (CakeRequest $record) => [
                Select::make('status')
                    ->label('Nouveau statut')
                    ->options(collect($record->status->nextOptions())->mapWithKeys(fn ($s) => [$s->value => $s->getLabel()]))
                    ->required()
                    ->native(false),
                Textarea::make('admin_notes')->label('Notes internes')->default($record->admin_notes)->rows(3)->maxLength(1000),
            ])
            ->action(function (CakeRequest $record, array $data): void {
                try {
                    app(CakeRequestService::class)->changeStatus($record, CakeRequestStatus::from($data['status']), $data['admin_notes'] ?? null);
                    Notification::make()->title('Demande mise à jour')->success()->send();
                } catch (DomainException $e) {
                    Notification::make()->title($e->getMessage())->danger()->send();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCakeRequests::route('/'),
            'view' => ViewCakeRequest::route('/{record}'),
        ];
    }
}
