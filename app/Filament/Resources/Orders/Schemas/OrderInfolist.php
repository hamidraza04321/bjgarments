<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'lg' => 3])
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        Section::make('Items')
                            ->icon(Heroicon::OutlinedShoppingBag)
                            ->schema([
                                ViewEntry::make('items')->hiddenLabel()->view('filament.orders.items'),
                            ]),
                        Section::make('History')
                            ->icon(Heroicon::OutlinedClock)
                            ->schema([
                                ViewEntry::make('events')->hiddenLabel()->view('filament.orders.history'),
                            ]),
                    ])->columnSpan(['lg' => 2]),

                    Group::make([
                        Section::make('Status')
                            ->icon(Heroicon::OutlinedFlag)
                            ->columns(2)
                            ->schema([
                                TextEntry::make('status')->badge(),
                                TextEntry::make('payment_status')
                                    ->label('Payment')
                                    ->badge()
                                    ->helperText(fn (Order $record): string => $record->payment_method->getLabel()),
                                TextEntry::make('courier')
                                    ->visible(fn (Order $record): bool => filled($record->courier)),
                                TextEntry::make('tracking_number')
                                    ->label('Tracking')
                                    ->copyable()
                                    ->visible(fn (Order $record): bool => filled($record->tracking_number)),
                            ]),
                        Section::make('Customer')
                            ->icon(Heroicon::OutlinedUser)
                            ->schema([
                                ViewEntry::make('customer')->hiddenLabel()->view('filament.orders.customer'),
                            ]),
                        Section::make('Notes')
                            ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                            ->visible(fn (Order $record): bool => filled($record->notes) || filled($record->admin_notes))
                            ->schema([
                                TextEntry::make('notes')
                                    ->label('From the customer')
                                    ->visible(fn (Order $record): bool => filled($record->notes)),
                                TextEntry::make('admin_notes')
                                    ->label('Staff notes')
                                    ->visible(fn (Order $record): bool => filled($record->admin_notes)),
                            ]),
                    ]),
                ]),
        ]);
    }
}
