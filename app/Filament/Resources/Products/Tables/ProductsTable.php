<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Support\ImagePlaceholder;
use App\Models\Product;
use App\Support\StoreMetrics;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('category.parent')->withCount('variants'))
            ->columns([
                ImageColumn::make('images')
                    ->label('')
                    ->disk('public')
                    ->limit(1)
                    ->square()
                    ->imageSize(52)
                    ->extraImgAttributes(['class' => 'bj-thumb'])
                    ->defaultImageUrl(fn (Product $record): string => ImagePlaceholder::for($record->name)),
                TextColumn::make('name')
                    ->label('Product')
                    ->searchable(['name', 'sku'])
                    ->sortable()
                    ->weight('semibold')
                    ->wrap()
                    ->description(fn (Product $record): string => collect([
                        $record->sku,
                        $record->category?->full_name,
                    ])->filter()->implode(' · ') ?: 'No category'),
                TextColumn::make('price')
                    ->sortable()
                    ->formatStateUsing(fn ($state): string => StoreMetrics::money((float) $state))
                    ->description(fn (Product $record): ?string => $record->discountPercent()
                        ? 'was '.StoreMetrics::money((float) $record->compare_at_price).' · '.$record->discountPercent().'% off'
                        : null),
                TextColumn::make('profit')
                    ->label('Profit / pc')
                    ->state(fn (Product $record): ?float => $record->profit())
                    ->formatStateUsing(fn ($state): string => StoreMetrics::money((float) $state))
                    ->placeholder('—')
                    ->color(fn ($state): string => $state === null ? 'gray' : ($state > 0 ? 'success' : 'danger'))
                    ->toggleable(),
                TextColumn::make('stock')
                    ->sortable()
                    ->badge()
                    ->formatStateUsing(fn (Product $record): string => match ($record->stockStatus()) {
                        Product::STOCK_OUT => 'Out of stock',
                        Product::STOCK_LOW => $record->stock.' left',
                        default => $record->track_stock ? $record->stock.' in stock' : 'Always available',
                    })
                    ->color(fn (Product $record): string => match ($record->stockStatus()) {
                        Product::STOCK_OUT => 'danger',
                        Product::STOCK_LOW => 'warning',
                        default => 'success',
                    })
                    ->description(fn (Product $record): ?string => $record->has_variants
                        ? $record->variants_count.' variants'
                        : null),
                ToggleColumn::make('is_active')
                    ->label('On website'),
                IconColumn::make('is_featured')
                    ->label('Featured')
                    ->boolean()
                    ->trueIcon(Heroicon::Star)
                    ->falseIcon(Heroicon::OutlinedStar)
                    ->trueColor('warning')
                    ->falseColor('gray')
                    ->toggleable(),
                TextColumn::make('updated_at')
                    ->label('Updated')
                    ->since()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('category')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('collections')
                    ->relationship('collections', 'name')
                    ->preload(),
                SelectFilter::make('stock_status')
                    ->label('Stock')
                    ->options([
                        Product::STOCK_IN => 'In stock',
                        Product::STOCK_LOW => 'Low stock',
                        Product::STOCK_OUT => 'Out of stock',
                    ])
                    ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                        Product::STOCK_LOW => $query->lowStock(),
                        Product::STOCK_OUT => $query->outOfStock(),
                        Product::STOCK_IN => $query->where(fn (Builder $q) => $q
                            ->where('track_stock', false)
                            ->orWhereColumn('stock', '>', 'low_stock_threshold')),
                        default => $query,
                    }),
                TernaryFilter::make('is_active')->label('On website'),
                TernaryFilter::make('is_featured')->label('Featured'),
                TrashedFilter::make(),
            ])
            ->filtersFormColumns(2)
            ->emptyStateIcon(Heroicon::OutlinedShoppingBag)
            ->emptyStateHeading('No products yet')
            ->emptyStateDescription('Add your first product with photos, price and sizes.')
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    ReplicateAction::make()
                        ->label('Duplicate')
                        ->modalDescription('Makes a hidden copy with the same details, sizes and stock, so you can edit it.')
                        ->excludeAttributes(['slug', 'sku', 'variants_count'])
                        ->beforeReplicaSaved(function (Product $replica): void {
                            $replica->name = $replica->name.' (copy)';
                            $replica->is_active = false;
                        })
                        ->afterReplicaSaved(function (Product $replica, Product $record): void {
                            $replica->collections()->sync($record->collections()->pluck('collections.id'));

                            foreach ($record->variants as $variant) {
                                $replica->variants()->create($variant->only([
                                    'size_id', 'color_id', 'price', 'stock', 'is_active', 'sort_order',
                                ]));
                            }
                        })
                        ->successRedirectUrl(fn (Product $replica): string => ProductResource::getUrl('edit', ['record' => $replica])),
                    DeleteAction::make(),
                    RestoreAction::make(),
                    ForceDeleteAction::make()
                        ->modalDescription('This removes the product and its photos for good.'),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('show')
                        ->label('Show on website')
                        ->icon(Heroicon::OutlinedEye)
                        ->action(fn (EloquentCollection $records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('hide')
                        ->label('Hide from website')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->action(fn (EloquentCollection $records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                ]),
            ]);
    }
}
