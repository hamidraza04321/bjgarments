<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderSource;
use App\Enums\PaymentMethod;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Schemas\CreateOrderForm;
use App\Support\Orders\OrderException;
use App\Support\Orders\PlaceOrder;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;

/**
 * Staff enter orders that came in on WhatsApp, a call or in the shop.
 * Stock is checked and taken off exactly like a website order.
 */
class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'New order';

    protected static bool $canCreateAnother = false;

    public function form(Schema $schema): Schema
    {
        return CreateOrderForm::configure($schema);
    }

    protected function handleRecordCreation(array $data): Model
    {
        try {
            return app(PlaceOrder::class)->create(
                collect($data['lines'] ?? [])->map(fn (array $line) => [
                    'product_id' => (int) ($line['product_id'] ?? 0),
                    'variant_id' => ($line['variant_id'] ?? null) ? (int) $line['variant_id'] : null,
                    'quantity' => (int) ($line['quantity'] ?? 0),
                ])->all(),
                $data,
                PaymentMethod::CashOnDelivery,
                [
                    'source' => OrderSource::from($data['source']),
                    'user' => auth()->user(),
                    'shipping' => $data['shipping'] ?? null,
                    'discount' => $data['discount'] ?? 0,
                    'confirmed' => (bool) ($data['confirmed'] ?? false),
                    'admin_notes' => $data['admin_notes'] ?? null,
                ],
            );
        } catch (OrderException $e) {
            Notification::make()->title('Order not saved')->body($e->getMessage())->danger()->persistent()->send();

            throw new Halt;
        }
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Order '.$this->getRecord()->order_number.' saved';
    }

    protected function getRedirectUrl(): string
    {
        return OrderResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
