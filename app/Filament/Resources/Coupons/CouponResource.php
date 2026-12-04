<?php

namespace App\Filament\Resources\Coupons;

use App\Enums\CouponType;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Coupons\Pages\EditCoupon;
use App\Filament\Resources\Coupons\Pages\ListCoupons;
use App\Models\Coupon;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/** Discount codes for sales, influencers and returning customers. */
class CouponResource extends Resource
{
    protected static ?string $model = Coupon::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Sales';

    protected static ?string $navigationLabel = 'Discount codes';

    protected static ?string $modelLabel = 'discount code';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'code';

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withUses()
            ->withSum(['orders as sales_total' => fn (Builder $query) => $query->where('status', '!=', 'cancelled')], 'total')
            ->withSum(['orders as discount_total' => fn (Builder $query) => $query->where('status', '!=', 'cancelled')], 'discount');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Code')
                            ->columns(2)
                            ->schema([
                                TextInput::make('code')
                                    ->required()
                                    ->maxLength(40)
                                    ->regex('/^[A-Za-z0-9_-]+$/')
                                    ->validationMessages(['regex' => 'Use letters and numbers only, no spaces.'])
                                    ->unique(ignoreRecord: true)
                                    ->dehydrateStateUsing(fn (?string $state): string => Coupon::normalize($state))
                                    ->placeholder('e.g. EID20')
                                    ->extraInputAttributes(['style' => 'text-transform: uppercase; letter-spacing: .06em; font-weight: 600'])
                                    ->suffixAction(
                                        Action::make('generate')
                                            ->icon(Heroicon::OutlinedArrowPath)
                                            ->tooltip('Make a random code')
                                            ->action(fn (Set $set) => $set('code', Str::upper(Str::random(8))))
                                    ),
                                TextInput::make('description')
                                    ->label('Note for staff')
                                    ->maxLength(255)
                                    ->placeholder('e.g. Instagram influencer – Sana'),
                            ]),
                        Section::make('Discount')
                            ->columns(2)
                            ->schema([
                                ToggleButtons::make('type')
                                    ->options(CouponType::class)
                                    ->icons([
                                        CouponType::Percent->value => Heroicon::OutlinedReceiptPercent,
                                        CouponType::Fixed->value => Heroicon::OutlinedBanknotes,
                                        CouponType::FreeShipping->value => Heroicon::OutlinedTruck,
                                    ])
                                    ->default(CouponType::Percent->value)
                                    ->inline()
                                    ->required()
                                    ->live()
                                    ->columnSpanFull(),
                                TextInput::make('value')
                                    ->label(fn (Get $get): string => self::typeOf($get) === CouponType::Percent ? 'Percent off' : 'Rupees off')
                                    ->numeric()
                                    ->required(fn (Get $get): bool => self::typeOf($get) !== CouponType::FreeShipping)
                                    ->visible(fn (Get $get): bool => self::typeOf($get) !== CouponType::FreeShipping)
                                    ->minValue(1)
                                    ->maxValue(fn (Get $get): int => self::typeOf($get) === CouponType::Percent ? 90 : 100000)
                                    ->prefix(fn (Get $get): ?string => self::typeOf($get) === CouponType::Percent ? null : 'Rs')
                                    ->suffix(fn (Get $get): ?string => self::typeOf($get) === CouponType::Percent ? '%' : null),
                                TextInput::make('max_discount')
                                    ->label('Most it can take off')
                                    ->numeric()
                                    ->minValue(1)
                                    ->prefix('Rs')
                                    ->visible(fn (Get $get): bool => self::typeOf($get) === CouponType::Percent)
                                    ->helperText('Optional cap, e.g. 20% but never more than Rs 1,000.'),
                                TextInput::make('min_subtotal')
                                    ->label('Minimum order')
                                    ->numeric()
                                    ->minValue(0)
                                    ->prefix('Rs')
                                    ->helperText('Optional. Items total needed to use the code.'),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Limits')
                            ->schema([
                                Toggle::make('is_active')->label('Code works')->default(true),
                                TextInput::make('usage_limit')->label('Total uses')->numeric()->integer()->minValue(1)
                                    ->placeholder('No limit')
                                    ->helperText('e.g. first 100 customers.'),
                                TextInput::make('per_customer_limit')->label('Uses per customer')->numeric()->integer()->minValue(1)
                                    ->placeholder('No limit')
                                    ->default(1)
                                    ->helperText('Counted by mobile number.'),
                                Toggle::make('first_order_only')->label('First order only')
                                    ->helperText('Only for numbers that never ordered before.'),
                            ]),
                        Section::make('Dates')
                            ->schema([
                                DateTimePicker::make('starts_at')->label('Starts')->seconds(false)->native(false),
                                DateTimePicker::make('ends_at')->label('Ends')->seconds(false)->native(false)->after('starts_at'),
                            ]),
                        Section::make('Results')
                            ->visibleOn('edit')
                            ->columns(2)
                            ->schema([
                                TextEntry::make('uses_count')->label('Orders')->state(fn (?Coupon $record): int => (int) $record?->uses()->count()),
                                TextEntry::make('sales')->label('Sales')
                                    ->state(fn (?Coupon $record): string => money($record?->uses()->sum('total') ?? 0)),
                                TextEntry::make('given')->label('Discount given')
                                    ->state(fn (?Coupon $record): string => money($record?->uses()->sum('discount') ?? 0))
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    protected static function typeOf(Get $get): ?CouponType
    {
        $type = $get('type');

        return $type instanceof CouponType ? $type : CouponType::tryFrom((string) $type);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->weight('bold')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Code copied')
                    ->fontFamily('mono')
                    ->description(fn (Coupon $record): ?string => $record->description),
                TextColumn::make('offer')
                    ->state(fn (Coupon $record): string => $record->summary()
                        .($record->min_subtotal ? ' · min '.money($record->min_subtotal) : ''))
                    ->badge()
                    ->color('primary'),
                TextColumn::make('uses_count')
                    ->label('Used')
                    ->formatStateUsing(fn (Coupon $record, $state): string => $record->usage_limit ? "{$state} / {$record->usage_limit}" : (string) $state)
                    ->sortable()
                    ->alignCenter(),
                TextColumn::make('sales_total')->label('Sales')->formatStateUsing(fn ($state): string => money($state ?? 0))->sortable(),
                TextColumn::make('status')
                    ->state(fn (Coupon $record): string => match (true) {
                        ! $record->is_active => 'Off',
                        $record->starts_at?->isFuture() => 'Starts '.$record->starts_at->format('d M'),
                        $record->ends_at?->isPast() => 'Expired',
                        $record->usage_limit !== null && $record->uses_count >= $record->usage_limit => 'Used up',
                        $record->ends_at !== null => 'Until '.$record->ends_at->format('d M'),
                        default => 'Active',
                    })
                    ->badge()
                    ->color(fn (string $state): string => match (true) {
                        $state === 'Active', str_starts_with($state, 'Until') => 'success',
                        str_starts_with($state, 'Starts') => 'info',
                        default => 'gray',
                    }),
                ToggleColumn::make('is_active')->label('On'),
            ])
            ->filters([
                TernaryFilter::make('is_active')->label('Switched on'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    Action::make('copyLink')
                        ->label('Share on WhatsApp')
                        ->icon(Heroicon::OutlinedChatBubbleLeftRight)
                        ->url(fn (Coupon $record): string => 'https://wa.me/?text='.rawurlencode(
                            'Use code '.$record->code.' for '.$record->summary().' at '.config('app.name').': '.route('shop')
                        ), shouldOpenInNewTab: true),
                    DeleteAction::make()
                        ->modalDescription('Orders that used this code keep their discount.'),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedTicket)
            ->emptyStateHeading('No discount codes yet')
            ->emptyStateDescription('Make codes like EID20 for sales, influencers or customers who come back.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCoupons::route('/'),
            'create' => CreateCoupon::route('/create'),
            'edit' => EditCoupon::route('/{record}/edit'),
        ];
    }
}
