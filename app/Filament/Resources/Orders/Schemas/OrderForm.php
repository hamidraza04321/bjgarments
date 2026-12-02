<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\PaymentStatus;
use App\Livewire\Store\Checkout;
use App\Models\Order;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Editing an existing order's details. Items cannot be changed here:
 * cancel the order and enter a new one instead, so stock stays right.
 */
class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Customer & delivery address')
                        ->icon(Heroicon::OutlinedUser)
                        ->columns(2)
                        ->schema(self::customerFields()),
                    Section::make('Staff notes')
                        ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                        ->schema([
                            Textarea::make('admin_notes')->hiddenLabel()->rows(3)->placeholder('Only staff can see this'),
                        ]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make('Delivery & payment')
                        ->icon(Heroicon::OutlinedTruck)
                        ->schema([
                            TextInput::make('courier')->datalist(config('store.couriers', []))->maxLength(60),
                            TextInput::make('tracking_number')->label('Tracking number')->maxLength(80),
                            Select::make('payment_status')->label('Payment')->options(PaymentStatus::class)->required()->native(false),
                            TextInput::make('shipping')->label('Delivery charge')->numeric()->minValue(0)->prefix(config('store.currency'))->required(),
                            TextInput::make('discount')->numeric()->minValue(0)->prefix(config('store.currency'))->required()
                                ->helperText('The order total is worked out again when you save.'),
                        ]),
                ]),
            ]);
    }

    /** Name, phone, email, city, address and notes – shared with the new order form. */
    public static function customerFields(bool $withNotes = true): array
    {
        return array_filter([
            TextInput::make('customer_name')->label('Full name')->required()->maxLength(100),
            self::phoneField(),
            TextInput::make('email')->email()->maxLength(150),
            TextInput::make('city')->required()->maxLength(60)->datalist(Checkout::CITIES),
            Textarea::make('address')->label('Full address')->required()->rows(2)->maxLength(500)->columnSpanFull(),
            $withNotes ? Textarea::make('notes')->label('Customer notes')->rows(2)->maxLength(500)->columnSpanFull() : null,
        ]);
    }

    public static function phoneField(): TextInput
    {
        return TextInput::make('phone')
            ->label('Mobile number')
            ->tel()
            ->required()
            ->maxLength(20)
            ->placeholder('03XX XXXXXXX')
            ->rule(fn (): Closure => function (string $attribute, $value, Closure $fail) {
                if (! Order::isValidPhone((string) $value)) {
                    $fail('Enter a valid mobile number, e.g. 0300 1234567.');
                }
            });
    }
}
