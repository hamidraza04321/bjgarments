<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class LatestOrders extends TableWidget
{
    protected static ?int $sort = -6;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Latest orders';

    public static function canView(): bool
    {
        return auth()->user()?->can('viewAny', Order::class) ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Order::query()->latest()->limit(6))
            ->paginated(false)
            ->poll('30s')
            ->columns([
                TextColumn::make('order_number')->label('Order')->weight('semibold'),
                TextColumn::make('customer_name')->label('Customer')->description(fn (Order $record) => $record->city),
                TextColumn::make('total')->formatStateUsing(fn ($state) => money($state)),
                TextColumn::make('status')->badge(),
                TextColumn::make('created_at')->label('Placed')->since(),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->headerActions([
                Action::make('all')
                    ->label('All orders')
                    ->link()
                    ->url(OrderResource::getUrl('index')),
            ])
            ->emptyStateHeading('No orders yet')
            ->emptyStateDescription('New website orders will show up here.');
    }
}
