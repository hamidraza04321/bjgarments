<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipped = 'shipped';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Confirmed => 'Confirmed',
            self::Shipped => 'Shipped',
            self::Delivered => 'Delivered',
            self::Cancelled => 'Cancelled',
            self::Returned => 'Returned',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Shipped => 'primary',
            self::Delivered => 'success',
            self::Cancelled, self::Returned => 'danger',
        };
    }

    /** What the customer sees on the tracking page. */
    public function customerMessage(): string
    {
        return match ($this) {
            self::Pending => 'We have received your order and will call you to confirm it.',
            self::Confirmed => 'Your order is confirmed and being packed.',
            self::Shipped => 'Your order is on its way.',
            self::Delivered => 'Your order has been delivered. Thank you for shopping with us!',
            self::Cancelled => 'This order was cancelled.',
            self::Returned => 'This order was returned.',
        };
    }

    /** The normal journey of an order, for the progress bar. */
    public static function journey(): array
    {
        return [self::Pending, self::Confirmed, self::Shipped, self::Delivered];
    }
}
