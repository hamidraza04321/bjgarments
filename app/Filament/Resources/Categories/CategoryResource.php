<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Filament\Support\CatalogFields;
use App\Filament\Support\ImagePlaceholder;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Category details')
                            ->columns(2)
                            ->schema([
                                CatalogFields::name('e.g. Men Kurta'),
                                CatalogFields::slug('/category'),
                                Select::make('parent_id')
                                    ->label('Parent category')
                                    ->relationship(
                                        'parent',
                                        'name',
                                        // Two levels only: a parent must itself be top level.
                                        fn (Builder $query, ?Category $record) => $query
                                            ->whereNull('parent_id')
                                            ->when($record, fn (Builder $q) => $q->whereKeyNot($record->getKey())),
                                    )
                                    ->searchable()
                                    ->preload()
                                    ->placeholder('None (top level)')
                                    ->helperText('e.g. "Kurta" can sit under "Men".')
                                    ->disabled(fn (?Category $record): bool => (bool) $record?->children()->exists())
                                    ->columnSpanFull(),
                                Textarea::make('description')
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ]),
                        CatalogFields::seoSection(),
                    ]),

                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Visibility')
                            ->schema([
                                Toggle::make('is_active')
                                    ->label('Show on website')
                                    ->default(true),
                                Toggle::make('show_in_menu')
                                    ->label('Show in top menu')
                                    ->default(true),
                                TextInput::make('sort_order')
                                    ->label('Position')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->helperText('Lower numbers come first in the menu.'),
                            ]),
                        Section::make('Image')
                            ->schema([
                                FileUpload::make('image')
                                    ->hiddenLabel()
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('categories')
                                    ->maxSize(4096)
                                    ->helperText('Square image works best (e.g. 800 × 800).'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            // Each parent first, then its sub-categories, all by menu position.
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with('parent')
                ->orderByRaw('COALESCE((SELECT p.sort_order FROM categories p WHERE p.id = categories.parent_id), categories.sort_order)')
                ->orderByRaw('COALESCE(categories.parent_id, categories.id)')
                ->orderByRaw('categories.parent_id IS NOT NULL')
                ->orderBy('categories.sort_order'))
            ->columns([
                ImageColumn::make('image')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->imageSize(44)
                    ->defaultImageUrl(fn (Category $record): string => ImagePlaceholder::for($record->name)),
                TextColumn::make('name')
                    ->searchable()
                    ->weight('semibold')
                    ->formatStateUsing(fn (Category $record): string => $record->parent_id ? '↳  '.$record->name : $record->name)
                    ->description(fn (Category $record): ?string => $record->parent ? 'in '.$record->parent->name : null),
                TextColumn::make('products_count')
                    ->label('Products')
                    ->counts('products')
                    ->badge()
                    ->color('gray'),
                ToggleColumn::make('is_active')
                    ->label('On website'),
                IconColumn::make('show_in_menu')
                    ->label('In menu')
                    ->boolean()
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('parent_id')
                    ->label('Parent')
                    ->relationship('parent', 'name', fn (Builder $query) => $query->whereNull('parent_id')),
                TernaryFilter::make('is_active')->label('On website'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedSquares2x2)
            ->emptyStateHeading('No categories yet')
            ->emptyStateDescription('Start with groups like Men, Women and Kids.')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->modalDescription('Products in this category will stay, but without a category. Sub-categories become top level.'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCategories::route('/'),
            'create' => CreateCategory::route('/create'),
            'edit' => EditCategory::route('/{record}/edit'),
        ];
    }
}
