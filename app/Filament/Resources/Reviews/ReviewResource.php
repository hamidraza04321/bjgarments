<?php

namespace App\Filament\Resources\Reviews;

use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Reviews\Pages\EditReview;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Models\Review;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use UnitEnum;

/** Approve, hide and reply to product reviews. */
class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Reviews';

    protected static ?int $navigationSort = 3;

    public static function getNavigationBadge(): ?string
    {
        $pending = Review::query()->where('is_approved', false)->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Waiting for approval';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Review')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('product.name')
                                    ->label('Product')
                                    ->url(fn (Review $record): ?string => $record->product ? ProductResource::getUrl('edit', ['record' => $record->product]) : null)
                                    ->color('primary'),
                                Select::make('rating')
                                    ->options([5 => '★★★★★  5', 4 => '★★★★  4', 3 => '★★★  3', 2 => '★★  2', 1 => '★  1'])
                                    ->required(),
                                Textarea::make('body')->label('Comment')->rows(5)->maxLength(1500)->columnSpanFull()
                                    ->helperText('You may fix spelling, but keep the customer\'s meaning.'),
                            ]),
                        Section::make('Your reply')
                            ->description('Shown under the review on the website. A polite reply to a bad review builds trust.')
                            ->schema([
                                Textarea::make('reply')->hiddenLabel()->rows(3)->maxLength(1000)
                                    ->placeholder('e.g. Thank you! We are glad you liked the stitching.'),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Show')
                            ->schema([
                                Toggle::make('is_approved')->label('Show on website'),
                                Toggle::make('is_verified')->label('Verified buyer')
                                    ->helperText('Set by itself when this number received the product.'),
                            ]),
                        Section::make('Customer')
                            ->schema([
                                TextInput::make('name')->required()->maxLength(80),
                                TextInput::make('city')->maxLength(60),
                                TextEntry::make('phone')->label('Mobile number')->placeholder('–'),
                                TextEntry::make('created_at')->label('Written')->dateTime('d M Y, g:i a'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with('product'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('rating')
                    ->label('Stars')
                    ->formatStateUsing(fn (int $state): string => str_repeat('★', $state).str_repeat('☆', 5 - $state))
                    ->color(fn (int $state): string => $state >= 4 ? 'warning' : ($state === 3 ? 'gray' : 'danger'))
                    ->sortable(),
                TextColumn::make('body')
                    ->label('Review')
                    ->limit(90)
                    ->wrap()
                    ->searchable()
                    ->description(fn (Review $record): string => Str::limit($record->product?->name ?? 'Deleted product', 40)),
                TextColumn::make('name')
                    ->label('Customer')
                    ->searchable(['name', 'phone'])
                    ->description(fn (Review $record): ?string => $record->city),
                TextColumn::make('verified')
                    ->label('Buyer')
                    ->state(fn (Review $record): ?string => $record->is_verified ? 'Verified' : null)
                    ->badge()
                    ->color('success')
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->tooltip('Received this product')
                    ->placeholder('–'),
                TextColumn::make('is_approved')
                    ->label('Status')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Showing' : 'Waiting')
                    ->badge()
                    ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
                TextColumn::make('created_at')->label('Written')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_approved')
                    ->label('Status')
                    ->trueLabel('Showing')
                    ->falseLabel('Waiting for approval'),
                SelectFilter::make('rating')
                    ->label('Stars')
                    ->options([5 => '5 stars', 4 => '4 stars', 3 => '3 stars', 2 => '2 stars', 1 => '1 star']),
                TernaryFilter::make('is_verified')->label('Verified buyer'),
            ])
            ->recordActions([
                Action::make('approve')
                    ->label('Approve')
                    ->icon(Heroicon::OutlinedCheck)
                    ->color('success')
                    ->button()
                    ->size('sm')
                    ->visible(fn (Review $record): bool => ! $record->is_approved && (auth()->user()?->can('update', $record) ?? false))
                    ->action(function (Review $record): void {
                        $record->update(['is_approved' => true]);
                        Notification::make()->title('Review approved')->body('It now shows on the product page.')->success()->send();
                    }),
                ActionGroup::make([
                    EditAction::make()->label('Open & reply'),
                    Action::make('hide')
                        ->label('Hide from website')
                        ->icon(Heroicon::OutlinedEyeSlash)
                        ->visible(fn (Review $record): bool => $record->is_approved && (auth()->user()?->can('update', $record) ?? false))
                        ->action(fn (Review $record) => $record->update(['is_approved' => false])),
                    Action::make('view')
                        ->label('See on website')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->visible(fn (Review $record): bool => (bool) $record->product?->is_active)
                        ->url(fn (Review $record): string => route('product', $record->product).'#reviews', shouldOpenInNewTab: true),
                    DeleteAction::make(),
                ]),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('approveSelected')
                        ->label('Approve selected')
                        ->icon(Heroicon::OutlinedCheck)
                        ->color('success')
                        ->action(function (Collection $records): void {
                            $records->each(fn (Review $review) => $review->update(['is_approved' => true]));
                            Notification::make()->title($records->count().' reviews approved')->success()->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedStar)
            ->emptyStateHeading('No reviews yet')
            ->emptyStateDescription('Customers can rate products from the product page. New reviews wait here for your approval.');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReviews::route('/'),
            'edit' => EditReview::route('/{record}/edit'),
        ];
    }
}
