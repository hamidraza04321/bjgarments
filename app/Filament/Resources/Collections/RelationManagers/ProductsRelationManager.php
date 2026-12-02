<?php

namespace App\Filament\Resources\Collections\RelationManagers;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\ImagePlaceholder;
use App\Models\Product;
use App\Support\StoreMetrics;
use Filament\Actions\Action;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ProductsRelationManager extends RelationManager
{
    protected static string $relationship = 'products';

    protected static ?string $title = 'Products in this collection';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                ImageColumn::make('images')
                    ->label('')
                    ->disk('public')
                    ->limit(1)
                    ->square()
                    ->imageSize(44)
                    ->defaultImageUrl(fn (Product $record): string => ImagePlaceholder::for($record->name)),
                TextColumn::make('name')
                    ->searchable()
                    ->weight('semibold')
                    ->description(fn (Product $record): ?string => $record->sku),
                TextColumn::make('price')
                    ->formatStateUsing(fn ($state): string => StoreMetrics::money((float) $state)),
                TextColumn::make('stock')
                    ->badge()
                    ->color(fn (Product $record): string => match ($record->stockStatus()) {
                        Product::STOCK_OUT => 'danger',
                        Product::STOCK_LOW => 'warning',
                        default => 'success',
                    }),
            ])
            ->reorderable('collection_product.sort_order')
            ->defaultSort('collection_product.sort_order')
            ->emptyStateHeading('No products in this collection')
            ->emptyStateDescription('Use "Add products" to pick from your catalog.')
            ->headerActions([
                AttachAction::make()
                    ->label('Add products')
                    ->icon(Heroicon::OutlinedPlus)
                    ->multiple()
                    ->preloadRecordSelect()
                    ->recordSelectSearchColumns(['name', 'sku']),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Open')
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('gray')
                    ->url(fn (Product $record): string => ProductResource::getUrl('edit', ['record' => $record])),
                DetachAction::make()->label('Remove'),
            ])
            ->toolbarActions([
                DetachBulkAction::make()->label('Remove selected'),
            ]);
    }
}
