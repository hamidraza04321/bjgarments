<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Numbers shown on the admin dashboard.
 *
 * Shoppers check out as guests, so a "customer" is a unique phone number
 * across all orders. Cancelled and returned orders do not count as sales.
 */
class StoreMetrics
{
    /** Orders that count towards sales. */
    protected function sales(): Builder
    {
        return Order::query()->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Returned]);
    }

    public function salesToday(): float
    {
        return (float) $this->sales()->whereDate('created_at', Carbon::today())->sum('total');
    }

    public function ordersToday(): int
    {
        return Order::query()->whereDate('created_at', Carbon::today())->count();
    }

    public function pendingOrders(): int
    {
        return Order::query()->where('status', OrderStatus::Pending)->count();
    }

    public function productsCount(): int
    {
        return Product::query()->count();
    }

    /** Products running low or already out of stock. */
    public function lowStockCount(): int
    {
        return Product::query()
            ->where('track_stock', true)
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->count();
    }

    public function customersCount(): int
    {
        return Order::query()->distinct()->count('phone');
    }

    /** Phone numbers whose first ever order was placed this month. */
    public function newCustomersThisMonth(): int
    {
        return Order::query()
            ->selectRaw('phone, min(created_at) as first_order')
            ->groupBy('phone')
            ->havingRaw('min(created_at) >= ?', [Carbon::now()->startOfMonth()])
            ->get()
            ->count();
    }

    /**
     * Sales per day for the last $days days, oldest first.
     *
     * @return array<string, float> keyed by "j M" label
     */
    public function dailySales(int $days = 30): array
    {
        $from = Carbon::today()->subDays($days - 1);

        $totals = $this->sales()
            ->where('created_at', '>=', $from)
            ->selectRaw('date(created_at) as day, sum(total) as amount')
            ->groupBy('day')
            ->pluck('amount', 'day');

        $series = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $series[$date->format('j M')] = (float) ($totals[$date->toDateString()] ?? 0);
        }

        return $series;
    }

    public static function money(float $amount): string
    {
        return money($amount);
    }
}
