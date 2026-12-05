<?php

namespace Modules\Catalog\Filament\Resources\Products;

use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use Modules\Catalog\Enums\Allergen;
use Modules\Catalog\Filament\Resources\Products\Pages\CreateProduct;
use Modules\Catalog\Filament\Resources\Products\Pages\EditProduct;
use Modules\Catalog\Filament\Resources\Products\Pages\ListProducts;
use Modules\Catalog\Models\Product;
use UnitEnum;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCake;

    protected static string|UnitEnum|null $navigationGroup = 'Catalogue';

    protected static ?string $modelLabel = 'produit';

    protected static ?string $pluralModelLabel = 'produits';

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 10;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(3)->columnSpanFull()->schema([
                Section::make('Produit')
                    ->columnSpan(2)
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nom')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (string $operation, ?string $state, Set $set) => $operation === 'create' ? $set('slug', Str::slug((string) $state)) : null),
                        TextInput::make('slug')->label('Slug')->required()->maxLength(140)->unique(ignoreRecord: true),
                        Select::make('category_id')
                            ->label('Catégorie')
                            ->relationship('category', 'name')
                            ->required()
                            ->preload()
                            ->native(false),
                        TextInput::make('price')->label('Prix')->numeric()->minValue(0)->step(0.05)->suffix('€')->required(),
                        TextInput::make('short_description')->label('Accroche')->maxLength(255)->columnSpanFull(),
                        Textarea::make('description')->label('Description')->rows(4)->columnSpanFull(),
                        Textarea::make('ingredients')->label('Ingrédients')->rows(3)->columnSpanFull(),
                    ]),
                Section::make('Publication')
                    ->columnSpan(1)
                    ->schema([
                        TextInput::make('baking_minutes')
                            ->label('Temps de cuisson par défaut')
                            ->numeric()
                            ->minValue(5)
                            ->maxValue(180)
                            ->suffix('min')
                            ->required()
                            ->default(20),
                        Toggle::make('is_featured')->label('Produit vedette'),
                        Toggle::make('is_active')->label('Actif')->default(true),
                        TextInput::make('available_quantity')
                            ->label('Disponible maintenant')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Calculé à partir des fournées et des commandes.')
                            ->visibleOn('edit'),
                    ]),
            ]),
            Section::make('Photos')
                ->columnSpanFull()
                ->schema([
                    SpatieMediaLibraryFileUpload::make('photos')
                        ->hiddenLabel()
                        ->collection('photos')
                        ->multiple()
                        ->reorderable()
                        ->image()
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->maxSize(5120)
                        ->panelLayout('grid'),
                ]),
            Section::make('Allergènes')
                ->columnSpanFull()
                ->schema([
                    CheckboxList::make('allergens')
                        ->hiddenLabel()
                        ->options(Allergen::class)
                        ->columns(['default' => 2, 'md' => 4, 'xl' => 7])
                        ->gridDirection('row'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                SpatieMediaLibraryImageColumn::make('photo')->label('')->collection('photos')->conversion('thumb')->limit(1)->imageSize(44),
                TextColumn::make('name')->label('Nom')->searchable()->sortable()->weight('medium'),
                TextColumn::make('category.name')->label('Catégorie')->badge()->color('gray'),
                TextColumn::make('price')->label('Prix')->money('EUR', locale: 'fr')->sortable(),
                TextColumn::make('baking_minutes')->label('Cuisson')->suffix(' min')->sortable(),
                TextColumn::make('available_quantity')
                    ->label('Disponible')
                    ->badge()
                    ->sortable()
                    ->color(fn (Product $record): string => match (true) {
                        $record->isSoldOut() => 'danger',
                        $record->isLowStock() => 'warning',
                        default => 'success',
                    }),
                IconColumn::make('is_featured')->label('Vedette')->boolean()->toggleable(),
                IconColumn::make('is_active')->label('Actif')->boolean(),
            ])
            ->filters([
                SelectFilter::make('category')->label('Catégorie')->relationship('category', 'name')->preload(),
                TernaryFilter::make('is_active')->label('Actif'),
                TernaryFilter::make('is_featured')->label('Vedette'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProducts::route('/'),
            'create' => CreateProduct::route('/create'),
            'edit' => EditProduct::route('/{record}/edit'),
        ];
    }
}
