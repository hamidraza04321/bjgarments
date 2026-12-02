<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Models\OrderEvent;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;

class EditOrder extends EditRecord
{
    protected static string $resource = OrderResource::class;

    /** @var array<string, mixed> */
    protected array $before = [];

    public function getTitle(): string|Htmlable
    {
        return 'Edit '.$this->getRecord()->order_number;
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->label('Back to order'),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Order $order */
        $order = $this->getRecord();
        $this->before = $order->only(array_keys($data));

        $data['phone'] = Order::normalizePhone($data['phone']);
        $data['discount'] = min((float) $order->subtotal, max(0, (float) $data['discount']));
        $data['shipping'] = max(0, (float) $data['shipping']);
        $data['total'] = round((float) $order->subtotal - $data['discount'] + $data['shipping'], 2);

        return $data;
    }

    protected function afterSave(): void
    {
        /** @var Order $order */
        $order = $this->getRecord();
        $labels = [
            'customer_name' => 'name', 'phone' => 'phone', 'email' => 'email', 'city' => 'city',
            'address' => 'address', 'notes' => 'customer notes', 'admin_notes' => 'staff notes',
            'courier' => 'courier', 'tracking_number' => 'tracking number', 'payment_status' => 'payment',
            'shipping' => 'delivery charge', 'discount' => 'discount',
        ];

        $changed = collect($order->getChanges())
            ->keys()
            ->map(fn (string $field) => $labels[$field] ?? null)
            ->filter()
            ->values();

        if ($changed->isNotEmpty()) {
            $order->log(OrderEvent::UPDATED, 'Changed '.$changed->implode(', ').'.', auth()->user());
        }
    }

    protected function getRedirectUrl(): string
    {
        return OrderResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
