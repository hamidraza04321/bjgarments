<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New product'),
        ];
    }

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'active' => Tab::make('On website')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', true)),
            'hidden' => Tab::make('Hidden')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_active', false)),
            'low' => Tab::make('Low stock')
                ->badge(fn (): ?int => Product::query()->lowStock()->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->lowStock()),
            'out' => Tab::make('Out of stock')
                ->badge(fn (): ?int => Product::query()->outOfStock()->count() ?: null)
                ->badgeColor('danger')
                ->modifyQueryUsing(fn (Builder $query) => $query->outOfStock()),
        ];
    }
}
