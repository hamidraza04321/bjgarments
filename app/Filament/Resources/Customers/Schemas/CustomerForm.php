<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Livewire\Store\Checkout;
use App\Models\Customer;
use App\Models\Order;
use Closure;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make('Details')
                    ->icon(Heroicon::OutlinedUser)
                    ->columns(2)
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextInput::make('name')->required()->maxLength(100),
                        TextInput::make('phone')
                            ->label('Mobile number')
                            ->tel()
                            ->required()
                            ->maxLength(20)
                            ->placeholder('03XX XXXXXXX')
                            ->rule(fn (?Customer $record): Closure => function (string $attribute, $value, Closure $fail) use ($record) {
                                if (! Order::isValidPhone((string) $value)) {
                                    $fail('Enter a valid mobile number, e.g. 0300 1234567.');

                                    return;
                                }

                                $taken = Customer::query()
                                    ->where('phone', Order::normalizePhone((string) $value))
                                    ->when($record, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($taken) {
                                    $fail('Another customer already has this number.');
                                }
                            }),
                        TextInput::make('email')->email()->maxLength(150),
                        TextInput::make('city')->maxLength(60)->datalist(Checkout::CITIES),
                        Textarea::make('address')->rows(2)->maxLength(500)->columnSpanFull(),
                        Textarea::make('notes')
                            ->label('Staff notes')
                            ->rows(2)
                            ->placeholder('e.g. Prefers delivery after 5pm')
                            ->helperText('Shown on every order from this customer.')
                            ->columnSpanFull(),
                    ]),

                Group::make([
                    Section::make('Order record')
                        ->icon(Heroicon::OutlinedChartBar)
                        ->visibleOn('edit')
                        ->columns(2)
                        ->schema([
                            TextEntry::make('orders_count')->label('Orders')->state(fn (?Customer $record) => (int) $record?->orders_count),
                            TextEntry::make('delivered_count')->label('Delivered')->state(fn (?Customer $record) => (int) $record?->delivered_count),
                            TextEntry::make('failed_count')
                                ->label('Cancelled / returned')
                                ->state(fn (?Customer $record) => (int) $record?->failed_count)
                                ->color(fn ($state) => $state > 0 ? 'danger' : null),
                            TextEntry::make('total_spent')
                                ->label('Spent')
                                ->state(fn (?Customer $record) => money($record?->total_spent ?? 0)),
                            TextEntry::make('success')
                                ->label('Delivery success')
                                ->state(fn (?Customer $record) => ($rate = $record?->successRate()) === null ? 'No finished orders yet' : $rate.'%')
                                ->badge()
                                ->color(fn (?Customer $record) => match (true) {
                                    $record?->successRate() === null => 'gray',
                                    $record->successRate() >= 80 => 'success',
                                    $record->successRate() >= 50 => 'warning',
                                    default => 'danger',
                                })
                                ->columnSpanFull(),
                        ]),
                    Section::make('Block')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->description('Blocked numbers cannot order on the website. Use this for fake orders.')
                        ->schema([
                            Toggle::make('is_blocked')->label('Block this customer')->live(),
                            TextInput::make('blocked_reason')
                                ->label('Reason')
                                ->maxLength(255)
                                ->placeholder('e.g. Refused 3 parcels')
                                ->visible(fn (Get $get): bool => (bool) $get('is_blocked')),
                        ]),
                ]),
            ]);
    }
}
