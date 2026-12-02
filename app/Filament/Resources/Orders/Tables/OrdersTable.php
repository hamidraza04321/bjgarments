<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Actions\OrderActions;
use App\Models\Order;
use App\Support\Orders\OrderException;
use App\Support\Orders\OrderWorkflow;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withSum('items as pieces', 'quantity'))
            ->defaultSort('created_at', 'desc')
            ->poll('30s')
            ->striped()
            ->columns([
                TextColumn::make('order_number')
                    ->label('Order')
                    ->weight('semibold')
                    ->searchable()
                    ->copyable()
                    ->description(fn (Order $record): string => $record->created_at->diffForHumans()),
                TextColumn::make('customer_name')
                    ->label('Customer')
                    ->searchable(['customer_name', 'phone'])
                    ->description(fn (Order $record): string => $record->phone),
                TextColumn::make('city')
                    ->searchable()
                    ->toggleable(),
                TextColumn::make('pieces')
                    ->label('Items')
                    ->alignCenter()
                    ->formatStateUsing(fn ($state): string => (int) $state.' '.str('pc')->plural((int) $state)),
                TextColumn::make('total')
                    ->formatStateUsing(fn ($state): string => money($state))
                    ->weight('semibold')
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->sortable(),
                TextColumn::make('source')
                    ->badge()
                    ->toggleable(),
                TextColumn::make('courier')
                    ->description(fn (Order $record): ?string => $record->tracking_number)
                    ->placeholder('–')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Placed')
                    ->dateTime('d M Y, g:i a')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(OrderStatus::class)
                    ->multiple(),
                SelectFilter::make('source')
                    ->options(OrderSource::class),
                Filter::make('placed')
                    ->schema([
                        DatePicker::make('from')->label('Placed from')->native(false),
                        DatePicker::make('until')->label('Placed until')->native(false),
                    ])
                    ->columns(2)
                    ->query(fn (Builder $query, array $data): Builder => $query
                        ->when($data['from'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '>=', $date))
                        ->when($data['until'] ?? null, fn (Builder $query, $date) => $query->whereDate('created_at', '<=', $date)))
                    ->indicateUsing(function (array $data): array {
                        return array_filter([
                            ($data['from'] ?? null) ? 'From '.\Illuminate\Support\Carbon::parse($data['from'])->format('d M') : null,
                            ($data['until'] ?? null) ? 'Until '.\Illuminate\Support\Carbon::parse($data['until'])->format('d M') : null,
                        ]);
                    }),
            ])
            ->recordUrl(fn (Order $record): string => \App\Filament\Resources\Orders\OrderResource::getUrl('view', ['record' => $record]))
            ->recordActions([
                ViewAction::make()->iconButton(),
                ActionGroup::make([
                    ...OrderActions::statusActions(),
                    OrderActions::print(),
                    EditAction::make()->label('Edit details'),
                ])->tooltip('More'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('confirmSelected')
                        ->label('Confirm selected')
                        ->icon(Heroicon::OutlinedCheckBadge)
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalDescription('Only orders that are still pending will be confirmed.')
                        ->visible(fn (): bool => auth()->user()?->can('Update:Order') ?? false)
                        ->action(function (Collection $records): void {
                            $done = 0;

                            foreach ($records as $order) {
                                if (! OrderWorkflow::canMove($order, OrderStatus::Confirmed)) {
                                    continue;
                                }

                                try {
                                    app(OrderWorkflow::class)->move($order, OrderStatus::Confirmed, auth()->user());
                                    $done++;
                                } catch (OrderException) {
                                    // Someone else changed it meanwhile.
                                }
                            }

                            Notification::make()->title("{$done} ".str('order')->plural($done).' confirmed')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('printSelected')
                        ->label('Print slips')
                        ->icon(Heroicon::OutlinedPrinter)
                        ->action(fn (Collection $records, $livewire) => $livewire->js(
                            'window.open('.json_encode(route('filament.admin.orders.print', ['ids' => $records->pluck('id')->implode(',')])).', "_blank")'
                        )),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedClipboardDocumentList)
            ->emptyStateHeading('No orders yet')
            ->emptyStateDescription('Orders from the website show up here. You can also add a WhatsApp or phone order by hand.');
    }
}
