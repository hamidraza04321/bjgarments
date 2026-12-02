<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Filament\Support\CatalogFields;
use App\Models\Category;
use App\Models\Color;
use App\Models\Size;
use App\Support\StoreMetrics;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        self::basicSection(),
                        self::photosSection(),
                        self::pricingSection(),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        self::statusSection(),
                        self::organiseSection(),
                        self::sizeChartSection(),
                        CatalogFields::seoSection(),
                    ]),
                // Full width so the variants table has room for every column.
                self::stockSection()->columnSpanFull(),
            ]);
    }

    private static function basicSection(): Section
    {
        return Section::make('Basic information')
            ->icon(Heroicon::OutlinedDocumentText)
            ->columns(2)
            ->schema([
                CatalogFields::name('e.g. Embroidered Lawn Kurta'),
                CatalogFields::slug('/product'),
                Textarea::make('short_description')
                    ->label('Short description')
                    ->rows(2)
                    ->maxLength(500)
                    ->helperText('One or two lines shown near the price.')
                    ->columnSpanFull(),
                RichEditor::make('description')
                    ->label('Full description')
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'strike'],
                        ['h2', 'h3', 'bulletList', 'orderedList'],
                        ['link', 'blockquote'],
                        ['undo', 'redo'],
                    ])
                    ->placeholder('Fabric, fit, wash care, what is included...')
                    ->columnSpanFull(),
            ]);
    }

    private static function photosSection(): Section
    {
        return Section::make('Photos')
            ->icon(Heroicon::OutlinedPhoto)
            ->description('Drag to reorder. The first photo is the main one.')
            ->schema([
                FileUpload::make('images')
                    ->hiddenLabel()
                    ->image()
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->imageEditor()
                    ->panelLayout('grid')
                    ->maxFiles(10)
                    ->maxSize(5120)
                    ->disk('public')
                    ->directory('products')
                    ->helperText('Up to 10 photos, 5 MB each. Portrait photos (e.g. 1200 × 1500) look best.'),
            ]);
    }

    private static function pricingSection(): Section
    {
        return Section::make('Pricing')
            ->icon(Heroicon::OutlinedBanknotes)
            ->columns(3)
            ->schema([
                TextInput::make('price')
                    ->label('Selling price')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rs')
                    ->live(onBlur: true),
                TextInput::make('compare_at_price')
                    ->label('Old price')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rs')
                    ->gt('price')
                    ->validationMessages(['gt' => 'Old price must be higher than the selling price.'])
                    ->helperText('Shown crossed out for a sale.')
                    ->live(onBlur: true),
                TextInput::make('cost_price')
                    ->label('Cost price')
                    ->numeric()
                    ->minValue(0)
                    ->prefix('Rs')
                    ->helperText('Only staff see this.')
                    ->live(onBlur: true),
                TextEntry::make('price_summary')
                    ->hiddenLabel()
                    ->columnSpanFull()
                    ->state(fn (Get $get): string => self::priceSummary($get))
                    ->html(),
            ]);
    }

    private static function stockSection(): Section
    {
        return Section::make('Sizes, colours & stock')
            ->icon(Heroicon::OutlinedArchiveBox)
            ->schema([
                Toggle::make('has_variants')
                    ->label('This product comes in different sizes or colours')
                    ->helperText('Each size/colour then gets its own stock.')
                    ->live(),

                Grid::make(['default' => 1, 'sm' => 2, 'lg' => 4])->schema([
                    TextInput::make('sku')
                        ->label('SKU / code')
                        ->maxLength(64)
                        ->unique(ignoreRecord: true)
                        ->placeholder('e.g. BJ-1001'),
                    TextInput::make('stock')
                        ->label('Stock (pieces)')
                        ->numeric()
                        ->integer()
                        ->default(0)
                        ->required(fn (Get $get): bool => ! $get('has_variants'))
                        ->visible(fn (Get $get): bool => ! $get('has_variants')),
                    TextInput::make('low_stock_threshold')
                        ->label('Low stock alert at')
                        ->numeric()
                        ->integer()
                        ->minValue(0)
                        ->default(5)
                        ->suffix('pcs'),
                    Toggle::make('track_stock')
                        ->label('Track stock')
                        ->helperText('Turn off for made-to-order items.')
                        ->default(true)
                        ->inline(false),
                ]),

                Section::make('Quick setup')
                    ->description('Pick sizes and colours, then press "Create variants". Existing rows are kept.')
                    ->compact()
                    ->secondary()
                    ->visible(fn (Get $get): bool => (bool) $get('has_variants'))
                    ->columns(2)
                    ->schema([
                        Select::make('pick_sizes')
                            ->label('Sizes')
                            ->multiple()
                            ->options(fn () => Size::orderBy('sort_order')->pluck('name', 'id'))
                            ->dehydrated(false),
                        Select::make('pick_colors')
                            ->label('Colours')
                            ->multiple()
                            ->options(fn () => Color::orderBy('sort_order')->pluck('name', 'id'))
                            ->dehydrated(false),
                        Actions::make([
                            Action::make('createVariants')
                                ->label('Create variants')
                                ->icon(Heroicon::OutlinedSparkles)
                                ->action(fn (Get $get, Set $set) => self::fillVariants($get, $set)),
                        ])->key('variantActions')->columnSpanFull(),
                    ]),

                Repeater::make('variants')
                    ->relationship()
                    ->visible(fn (Get $get): bool => (bool) $get('has_variants'))
                    ->table([
                        TableColumn::make('Size'),
                        TableColumn::make('Colour'),
                        TableColumn::make('SKU'),
                        TableColumn::make('Price (Rs)'),
                        TableColumn::make('Stock')->markAsRequired(),
                        TableColumn::make('Available'),
                    ])
                    ->schema([
                        Select::make('size_id')
                            ->options(fn () => Size::orderBy('sort_order')->pluck('name', 'id'))
                            ->placeholder('—'),
                        Select::make('color_id')
                            ->options(fn () => Color::orderBy('sort_order')->pluck('name', 'id'))
                            ->placeholder('—'),
                        TextInput::make('sku')
                            ->maxLength(64)
                            ->distinct(),
                        TextInput::make('price')
                            ->numeric()
                            ->minValue(0)
                            ->placeholder('Same'),
                        TextInput::make('stock')
                            ->numeric()
                            ->integer()
                            ->required()
                            ->default(0),
                        Toggle::make('is_active')
                            ->default(true),
                    ])
                    ->orderColumn('sort_order')
                    ->reorderable()
                    ->defaultItems(0)
                    ->addActionLabel('Add variant')
                    ->rule(fn (): Closure => self::variantRule())
                    ->columnSpanFull(),
            ]);
    }

    private static function statusSection(): Section
    {
        return Section::make('Status')
            ->icon(Heroicon::OutlinedEye)
            ->schema([
                Toggle::make('is_active')
                    ->label('Show on website')
                    ->default(true),
                Toggle::make('is_featured')
                    ->label('Featured')
                    ->helperText('Shown in the home page "Featured" row.'),
                Toggle::make('is_new_arrival')
                    ->label('New arrival')
                    ->helperText('Shown in "New Arrivals".'),
            ]);
    }

    private static function organiseSection(): Section
    {
        return Section::make('Organise')
            ->icon(Heroicon::OutlinedSquares2x2)
            ->schema([
                Select::make('category_id')
                    ->label('Category')
                    ->options(fn () => Category::with('parent')->orderBy('sort_order')->get()
                        ->sortBy('full_name')
                        ->mapWithKeys(fn (Category $c) => [$c->id => $c->full_name]))
                    ->searchable()
                    ->placeholder('Choose a category'),
                Select::make('collections')
                    ->relationship('collections', 'name')
                    ->multiple()
                    ->preload()
                    ->searchable()
                    ->helperText('e.g. Eid Collection, Summer Sale.'),
            ]);
    }

    private static function sizeChartSection(): Section
    {
        return Section::make('Size chart')
            ->icon(Heroicon::OutlinedTableCells)
            ->collapsible()
            ->schema([
                FileUpload::make('size_chart')
                    ->hiddenLabel()
                    ->image()
                    ->disk('public')
                    ->directory('size-charts')
                    ->maxSize(4096)
                    ->helperText('Optional picture of the size measurements.'),
            ]);
    }

    /** Adds a row for every picked size × colour that is not in the list yet. */
    private static function fillVariants(Get $get, Set $set): void
    {
        $sizes = $get('pick_sizes') ?: [null];
        $colors = $get('pick_colors') ?: [null];

        if ($sizes === [null] && $colors === [null]) {
            return;
        }

        $rows = $get('variants') ?? [];
        $existing = collect($rows)->map(fn (array $r) => ($r['size_id'] ?? '').'|'.($r['color_id'] ?? ''))->all();

        foreach ($sizes as $size) {
            foreach ($colors as $color) {
                $key = ($size ?? '').'|'.($color ?? '');

                if (in_array($key, $existing, true)) {
                    continue;
                }

                $rows[(string) Str::uuid()] = [
                    'size_id' => $size,
                    'color_id' => $color,
                    'sku' => null,
                    'price' => null,
                    'stock' => 0,
                    'is_active' => true,
                ];
                $existing[] = $key;
            }
        }

        $set('variants', $rows);
        $set('pick_sizes', []);
        $set('pick_colors', []);
    }

    /** Every variant needs a size or colour, and no combination may repeat. */
    private static function variantRule(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            $seen = [];

            foreach ((array) $value as $row) {
                $size = $row['size_id'] ?? null;
                $color = $row['color_id'] ?? null;

                if (blank($size) && blank($color)) {
                    $fail('Each variant needs a size or a colour.');

                    return;
                }

                $key = $size.'|'.$color;

                if (isset($seen[$key])) {
                    $fail('The same size and colour is listed twice.');

                    return;
                }

                $seen[$key] = true;
            }
        };
    }

    /** Live line under the prices: discount, profit and margin. */
    private static function priceSummary(Get $get): string
    {
        $price = (float) $get('price');
        $compare = (float) $get('compare_at_price');
        $cost = $get('cost_price');

        if ($price <= 0) {
            return '<span class="bj-price-hint">Enter a selling price to see discount and profit.</span>';
        }

        $chips = [];

        if ($compare > $price) {
            $off = (int) round(($compare - $price) / $compare * 100);
            $chips[] = '<span class="bj-chip bj-chip-rose">'.$off.'% off</span>';
        }

        if (filled($cost)) {
            $profit = $price - (float) $cost;
            $margin = (int) round($profit / $price * 100);
            $tone = $profit > 0 ? 'bj-chip-green' : 'bj-chip-red';
            $chips[] = '<span class="bj-chip '.$tone.'">Profit '.e(StoreMetrics::money($profit)).' per piece</span>';
            $chips[] = '<span class="bj-chip bj-chip-gray">Margin '.$margin.'%</span>';
        } else {
            $chips[] = '<span class="bj-price-hint">Add the cost price to see profit.</span>';
        }

        return '<div class="bj-chips">'.implode('', $chips).'</div>';
    }
}
