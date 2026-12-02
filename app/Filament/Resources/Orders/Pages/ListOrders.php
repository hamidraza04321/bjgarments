<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('New order'),
        ];
    }

    public function getTabs(): array
    {
        $count = fn (OrderStatus ...$statuses): ?int => Order::query()->whereIn('status', $statuses)->count() ?: null;

        return [
            'all' => Tab::make('All'),
            'pending' => Tab::make('To confirm')
                ->badge(fn () => $count(OrderStatus::Pending))
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Pending)),
            'confirmed' => Tab::make('To ship')
                ->badge(fn () => $count(OrderStatus::Confirmed))
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Confirmed)),
            'shipped' => Tab::make('On the way')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Shipped)),
            'delivered' => Tab::make('Delivered')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', OrderStatus::Delivered)),
            'closed' => Tab::make('Cancelled & returned')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])),
        ];
    }
}
