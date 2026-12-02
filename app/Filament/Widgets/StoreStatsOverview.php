<?php

namespace App\Filament\Widgets;

use App\Support\StoreMetrics;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StoreStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = -9;

    protected ?string $pollingInterval = null;

    protected function getColumns(): int|array|null
    {
        return ['default' => 1, 'sm' => 2, 'xl' => 4];
    }

    protected function getStats(): array
    {
        $metrics = app(StoreMetrics::class);
        $trend = array_values($metrics->dailySales(7));

        return [
            Stat::make('Sales today', StoreMetrics::money($metrics->salesToday()))
                ->description($metrics->ordersToday().' orders today')
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->chart($trend)
                ->color('success'),

            Stat::make('Pending orders', number_format($metrics->pendingOrders()))
                ->description('Waiting for confirmation')
                ->descriptionIcon(Heroicon::OutlinedClock)
                ->color('warning')
                ->url(auth()->user()?->can('viewAny', \App\Models\Order::class)
                    ? \App\Filament\Resources\Orders\OrderResource::getUrl('index', ['tab' => 'pending'])
                    : null),

            Stat::make('Products', number_format($metrics->productsCount()))
                ->description($metrics->lowStockCount().' low or out of stock')
                ->descriptionIcon(Heroicon::OutlinedTag)
                ->color('primary'),

            Stat::make('Customers', number_format($metrics->customersCount()))
                ->description($metrics->newCustomersThisMonth().' new this month')
                ->descriptionIcon(Heroicon::OutlinedUsers)
                ->color('info'),
        ];
    }
}
