<?php

namespace App\Support\Orders;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Throwable;

/**
 * Bell notification in the admin panel for every staff member who can
 * see orders, so a new website order is never missed.
 */
class NewOrderAlert
{
    public static function send(Order $order): void
    {
        try {
            $staff = User::query()
                ->where('is_active', true)
                ->get()
                ->filter(fn (User $user) => $user->can('viewAny', Order::class));

            if ($staff->isEmpty()) {
                return;
            }

            Notification::make()
                ->title("New order {$order->order_number}")
                ->body("{$order->customer_name}, {$order->city} · ".money($order->total))
                ->icon('heroicon-o-shopping-bag')
                ->iconColor('success')
                ->actions([
                    Action::make('open')
                        ->label('Open order')
                        ->button()
                        ->url(OrderResource::getUrl('view', ['record' => $order], panel: 'admin'))
                        ->markAsRead(),
                ])
                ->sendToDatabase($staff);
        } catch (Throwable $e) {
            // An alert must never stop a customer's order.
            report($e);
        }
    }
}
