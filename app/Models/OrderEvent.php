<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One line in an order's history: placed, status changed, note added. */
#[Fillable(['order_id', 'user_id', 'type', 'from_status', 'to_status', 'note'])]
class OrderEvent extends Model
{
    public const CREATED = 'created';

    public const STATUS = 'status';

    public const NOTE = 'note';

    public const UPDATED = 'updated';

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'from_status' => OrderStatus::class,
            'to_status' => OrderStatus::class,
            'created_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function title(): string
    {
        return match ($this->type) {
            self::CREATED => 'Order placed',
            self::STATUS => 'Marked as '.strtolower($this->to_status?->getLabel() ?? ''),
            self::NOTE => 'Note added',
            self::UPDATED => 'Details updated',
            default => ucfirst($this->type),
        };
    }
}
