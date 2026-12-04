<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\StoreSettings;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\Settings;
use Filament\Widgets\Widget;
use Spatie\Permission\Models\Role;

/**
 * Store launch checklist for the owner. Steps tick themselves off as the
 * matching module is built and filled in.
 */
class SetupChecklist extends Widget
{
    protected static ?int $sort = -7;

    protected int|string|array $columnSpan = 1;

    protected string $view = 'filament.widgets.setup-checklist';

    public static function canView(): bool
    {
        return auth()->user()?->hasRole(User::SUPER_ADMIN) ?? false;
    }

    protected function getViewData(): array
    {
        $steps = [
            ['label' => 'Create admin account', 'done' => true, 'tag' => null],
            ['label' => 'Set up staff roles', 'done' => Role::count() > 1, 'tag' => null],
            ['label' => 'Add categories', 'done' => Category::query()->exists(), 'tag' => null],
            ['label' => 'Add products with sizes & colours', 'done' => Product::query()->exists(), 'tag' => null],
            ['label' => 'Get your first website order', 'done' => Order::query()->exists(), 'tag' => null],
            ['label' => 'Store details, logo & WhatsApp', 'done' => Settings::has('store.contact.whatsapp'), 'tag' => null, 'url' => StoreSettings::getUrl()],
            ['label' => 'Delivery charges', 'done' => Settings::has('store.shipping.flat_rate'), 'tag' => null, 'url' => StoreSettings::getUrl()],
            ['label' => 'Connect domain & go live', 'done' => false, 'tag' => 'Soon'],
        ];

        $done = collect($steps)->where('done', true)->count();

        return [
            'steps' => $steps,
            'done' => $done,
            'total' => count($steps),
            'percent' => (int) round($done / count($steps) * 100),
        ];
    }
}
