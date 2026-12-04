<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Models\Customer;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('last_order_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->searchable(['name', 'phone'])
                    ->weight('semibold')
                    ->description(fn (Customer $record): string => $record->phone),
                TextColumn::make('city')->searchable()->placeholder('–')->toggleable(),
                TextColumn::make('orders_count')->label('Orders')->alignCenter()->sortable(),
                TextColumn::make('delivered_count')->label('Delivered')->alignCenter()->sortable()->color('success'),
                TextColumn::make('failed_count')
                    ->label('Cancelled / returned')
                    ->alignCenter()
                    ->sortable()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray'),
                TextColumn::make('total_spent')
                    ->label('Spent')
                    ->formatStateUsing(fn ($state) => money($state ?? 0))
                    ->sortable(),
                TextColumn::make('last_order_at')
                    ->label('Last order')
                    ->since()
                    ->sortable()
                    ->placeholder('Never'),
                TextColumn::make('blocked')
                    ->label('Status')
                    ->state(fn (Customer $record): ?string => $record->is_blocked ? 'Blocked' : null)
                    ->badge()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->tooltip(fn (Customer $record): ?string => $record->blocked_reason)
                    ->placeholder('–'),
            ])
            ->filters([
                TernaryFilter::make('is_blocked')->label('Blocked'),
                Filter::make('problem')
                    ->label('Has cancelled or returned orders')
                    ->query(fn (Builder $query) => $query->having('failed_count', '>', 0)),
                Filter::make('repeat')
                    ->label('Ordered more than once')
                    ->query(fn (Builder $query) => $query->having('orders_count', '>', 1)),
            ])
            ->recordActions([
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                    ->color('success')
                    ->iconButton()
                    ->url(fn (Customer $record): string => $record->whatsappUrl(), shouldOpenInNewTab: true),
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    Action::make('block')
                        ->label('Block')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->visible(fn (Customer $record): bool => ! $record->is_blocked && (auth()->user()?->can('update', $record) ?? false))
                        ->modalDescription('This number will not be able to order on the website.')
                        ->schema([
                            TextInput::make('blocked_reason')->label('Reason')->required()->placeholder('e.g. Refused 3 parcels'),
                        ])
                        ->action(function (Customer $record, array $data): void {
                            $record->update(['is_blocked' => true, 'blocked_reason' => $data['blocked_reason']]);
                            Notification::make()->title("{$record->name} blocked")->success()->send();
                        }),
                    Action::make('unblock')
                        ->label('Unblock')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->requiresConfirmation()
                        ->visible(fn (Customer $record): bool => $record->is_blocked && (auth()->user()?->can('update', $record) ?? false))
                        ->action(function (Customer $record): void {
                            $record->update(['is_blocked' => false, 'blocked_reason' => null]);
                            Notification::make()->title("{$record->name} can order again")->success()->send();
                        }),
                    DeleteAction::make()
                        ->visible(fn (Customer $record): bool => (int) $record->orders_count === 0),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedUserGroup)
            ->emptyStateHeading('No customers yet')
            ->emptyStateDescription('Everyone who orders is added here automatically, by mobile number.');
    }
}
