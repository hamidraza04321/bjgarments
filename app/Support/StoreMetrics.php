<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Carbon;

/**
 * Numbers shown on the admin dashboard.
 *
 * Orders and customers do not exist yet, so those figures are a real zero
 * until their modules land (customers in Phase 3, orders in Phase 4).
 */
class StoreMetrics
{
    public function salesToday(): float
    {
        return 0.0;
    }

    public function ordersToday(): int
    {
        return 0;
    }

    public function pendingOrders(): int
    {
        return 0;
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
        return 0;
    }

    public function newCustomersThisMonth(): int
    {
        return 0;
    }

    /**
     * Sales per day for the last $days days, oldest first.
     *
     * @return array<string, float> keyed by "j M" label
     */
    public function dailySales(int $days = 30): array
    {
        $series = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $series[Carbon::today()->subDays($i)->format('j M')] = 0.0;
        }

        return $series;
    }

    public static function money(float $amount): string
    {
        return 'Rs '.number_format($amount, 0);
    }
}
