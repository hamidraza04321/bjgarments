<?php

namespace App\Filament\Resources\Orders\Actions;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Support\Brand;
use App\Support\Orders\OrderException;
use App\Support\Orders\OrderWorkflow;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * Buttons that move an order along: used in the orders table and on the
 * order page. Each one only shows when that step is possible.
 */
class OrderActions
{
    /** @return array<Action> */
    public static function statusActions(): array
    {
        return [
            self::confirm(),
            self::ship(),
            self::deliver(),
            self::cancel(),
            self::return(),
        ];
    }

    public static function confirm(): Action
    {
        return self::statusAction('confirm', OrderStatus::Confirmed)
            ->label('Confirm')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('info')
            ->modalDescription('Mark this order as confirmed with the customer?')
            ->schema([
                Textarea::make('note')->label('Note (optional)')->rows(2)->placeholder('e.g. Confirmed on call'),
            ]);
    }

    public static function ship(): Action
    {
        return self::statusAction('ship', OrderStatus::Shipped)
            ->label('Ship')
            ->icon(Heroicon::OutlinedTruck)
            ->color('primary')
            ->modalDescription('Add the courier details so the customer can track the parcel.')
            ->fillForm(fn (Order $record): array => ['courier' => $record->courier, 'tracking_number' => $record->tracking_number])
            ->schema([
                TextInput::make('courier')
                    ->required()
                    ->datalist(config('store.couriers', []))
                    ->maxLength(60)
                    ->placeholder('e.g. TCS'),
                TextInput::make('tracking_number')
                    ->label('Tracking number')
                    ->maxLength(80),
                Textarea::make('note')->label('Note (optional)')->rows(2),
            ]);
    }

    public static function deliver(): Action
    {
        return self::statusAction('deliver', OrderStatus::Delivered)
            ->label('Mark delivered')
            ->icon(Heroicon::OutlinedHomeModern)
            ->color('success')
            ->modalDescription('The customer received the parcel and paid. The payment will be marked as received.');
    }

    public static function cancel(): Action
    {
        return self::statusAction('cancel', OrderStatus::Cancelled)
            ->label('Cancel order')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->modalDescription('Cancelled orders cannot be opened again.')
            ->schema([
                Textarea::make('note')->label('Reason')->required()->rows(2)->placeholder('e.g. Customer did not answer calls'),
                Toggle::make('restock')->label('Put the items back in stock')->default(true),
            ]);
    }

    public static function return(): Action
    {
        return self::statusAction('markReturned', OrderStatus::Returned)
            ->label('Mark returned')
            ->icon(Heroicon::OutlinedArrowUturnLeft)
            ->color('danger')
            ->modalDescription('The parcel came back to the shop.')
            ->schema([
                Textarea::make('note')->label('Reason')->required()->rows(2)->placeholder('e.g. Customer refused the parcel'),
                Toggle::make('restock')->label('Items are fine – put them back in stock')->default(true),
            ]);
    }

    public static function addNote(): Action
    {
        return Action::make('addNote')
            ->label('Add note')
            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
            ->color('gray')
            ->visible(fn (Order $record): bool => auth()->user()?->can('update', $record) ?? false)
            ->schema([
                Textarea::make('note')->hiddenLabel()->required()->rows(3)->placeholder('Only staff can see this'),
            ])
            ->modalHeading('Add a note to the order history')
            ->modalSubmitActionLabel('Save note')
            ->action(function (Order $record, array $data): void {
                $record->log(OrderEvent::NOTE, $data['note'], auth()->user());
                Notification::make()->title('Note added')->success()->send();
            });
    }

    public static function whatsapp(): ActionGroup
    {
        return ActionGroup::make([
            self::whatsappMessage('waConfirm', 'Ask to confirm', 'confirm')
                ->visible(fn (Order $record) => $record->status === OrderStatus::Pending),
            self::whatsappMessage('waShipped', 'Send tracking', 'shipped')
                ->visible(fn (Order $record) => $record->status === OrderStatus::Shipped),
            self::whatsappMessage('waChat', 'Open chat', 'general'),
        ])
            ->label('WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->button();
    }

    public static function print(): Action
    {
        return Action::make('print')
            ->label('Print slip')
            ->icon(Heroicon::OutlinedPrinter)
            ->color('gray')
            ->url(fn (Order $record): string => route('filament.admin.orders.print', ['ids' => $record->id]), shouldOpenInNewTab: true);
    }

    /** Fills a WhatsApp message template from config/store.php. */
    public static function message(Order $order, string $template): string
    {
        return strtr((string) config("store.whatsapp_messages.{$template}"), [
            '{name}' => str($order->customer_name)->before(' ')->toString(),
            '{order}' => $order->order_number,
            '{total}' => money($order->total),
            '{store}' => Brand::name(),
            '{courier}' => $order->courier ?: 'our courier',
            '{tracking}' => $order->tracking_number ?: '–',
            '{link}' => route('track-order', ['order' => $order->order_number]),
        ]);
    }

    protected static function whatsappMessage(string $name, string $label, string $template): Action
    {
        return Action::make($name)
            ->label($label)
            ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
            ->url(fn (Order $record): string => $record->whatsappUrl(self::message($record, $template)), shouldOpenInNewTab: true);
    }

    protected static function statusAction(string $name, OrderStatus $to): Action
    {
        return Action::make($name)
            ->visible(fn (Order $record): bool => OrderWorkflow::canMove($record, $to) && (auth()->user()?->can('update', $record) ?? false))
            ->requiresConfirmation()
            ->modalHeading(fn (Order $record): string => "{$to->getLabel()} · {$record->order_number}")
            ->modalSubmitActionLabel('Yes, mark '.strtolower($to->getLabel()))
            ->action(function (Order $record, array $data) use ($to): void {
                try {
                    app(OrderWorkflow::class)->move($record, $to, auth()->user(), $data);
                } catch (OrderException $e) {
                    Notification::make()->title('Not changed')->body($e->getMessage())->danger()->send();

                    return;
                }

                Notification::make()
                    ->title("{$record->order_number} marked as ".strtolower($to->getLabel()))
                    ->success()
                    ->send();
            });
    }
}
