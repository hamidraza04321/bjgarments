<?php

namespace App\Filament\Resources\Collections;

use App\Filament\Resources\Collections\Pages\CreateCollection;
use App\Filament\Resources\Collections\Pages\EditCollection;
use App\Filament\Resources\Collections\Pages\ListCollections;
use App\Filament\Resources\Collections\RelationManagers\ProductsRelationManager;
use App\Filament\Support\CatalogFields;
use App\Filament\Support\ImagePlaceholder;
use App\Models\Collection;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class CollectionResource extends Resource
{
    protected static ?string $model = Collection::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Collection details')
                            ->description('A hand-picked group of products, like "Eid Collection" or "Summer Sale".')
                            ->columns(2)
                            ->schema([
                                CatalogFields::name('e.g. Eid Collection 2026'),
                                CatalogFields::slug('/collection'),
                                Textarea::make('description')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                        CatalogFields::seoSection(),
                    ]),

                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Visibility')
                            ->schema([
                                Toggle::make('is_active')
                                    ->label('Show on website')
                                    ->default(true),
                                Toggle::make('is_featured')
                                    ->label('Feature on home page'),
                            ]),
                        Section::make('Banner')
                            ->schema([
                                FileUpload::make('banner')
                                    ->hiddenLabel()
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('collections')
                                    ->maxSize(5120)
                                    ->helperText('Wide image works best (e.g. 1600 × 600).'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('banner')
                    ->label('')
                    ->disk('public')
                    ->imageHeight(44)
                    ->imageWidth(88)
                    ->defaultImageUrl(fn (Collection $record): string => ImagePlaceholder::for($record->name)),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable()
                    ->weight('semibold')
                    ->description(fn (Collection $record): ?string => $record->is_featured ? 'Featured on home page' : null),
                TextColumn::make('products_count')
                    ->label('Products')
                    ->counts('products')
                    ->badge()
                    ->color('gray')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('On website'),
                ToggleColumn::make('is_featured')
                    ->label('Featured'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->filters([
                TernaryFilter::make('is_active')->label('On website'),
                TernaryFilter::make('is_featured')->label('Featured'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedSparkles)
            ->emptyStateHeading('No collections yet')
            ->emptyStateDescription('Group products for a season or sale, like "Eid Collection".')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Only the collection is deleted. Its products stay in the store.'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            ProductsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCollections::route('/'),
            'create' => CreateCollection::route('/create'),
            'edit' => EditCollection::route('/{record}/edit'),
        ];
    }
}
