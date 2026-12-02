<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Support\Brand;
use BezhanSalleh\FilamentShield\Resources\Roles\RoleResource;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class WelcomeBanner extends Widget
{
    protected static ?int $sort = -10;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.welcome-banner';

    protected function getViewData(): array
    {
        /** @var User $user */
        $user = auth()->user();
        $hour = Carbon::now()->hour;

        return [
            'greeting' => match (true) {
                $hour < 12 => 'Good morning',
                $hour < 17 => 'Good afternoon',
                default => 'Good evening',
            },
            'name' => $user->name,
            'store' => Brand::name(),
            'actions' => $this->quickActions(),
        ];
    }

    /**
     * Shortcuts the signed-in staff member is allowed to use.
     * Product and order shortcuts join here as those modules are built.
     *
     * @return list<array{label: string, url: string, icon: Heroicon, primary: bool}>
     */
    private function quickActions(): array
    {
        $actions = [];

        if (ProductResource::canCreate()) {
            $actions[] = ['label' => 'Add product', 'url' => ProductResource::getUrl('create'), 'icon' => Heroicon::OutlinedPlus, 'primary' => true];
        }

        if (UserResource::canCreate()) {
            $actions[] = ['label' => 'Add staff', 'url' => UserResource::getUrl('create'), 'icon' => Heroicon::OutlinedUserPlus, 'primary' => $actions === []];
        }

        if (RoleResource::canViewAny()) {
            $actions[] = ['label' => 'Roles & access', 'url' => RoleResource::getUrl(), 'icon' => Heroicon::OutlinedShieldCheck, 'primary' => false];
        }

        return $actions;
    }
}
