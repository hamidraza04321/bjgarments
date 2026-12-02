<?php

namespace App\Filament\Resources\Colors;

use App\Filament\Resources\Colors\Pages\ManageColors;
use App\Models\Color;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class ColorResource extends Resource
{
    protected static ?string $model = Color::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Catalog';

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true)
                    ->placeholder('e.g. Black, Maroon, Sky Blue'),
                ColorPicker::make('hex')
                    ->label('Swatch colour')
                    ->helperText('Shown as a dot on the website.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('hex')
                    ->label('')
                    ->width('1%'),
                TextColumn::make('name')
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('variants_count')
                    ->label('Used in')
                    ->counts('variants')
                    ->suffix(' variants')
                    ->color('gray'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->paginated(false)
            ->emptyStateHeading('No colours yet')
            ->emptyStateDescription('Add the colours you sell so products can use them.')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make()
                    ->disabled(fn (Color $record): bool => $record->variants()->exists())
                    ->tooltip(fn (Color $record): ?string => $record->variants()->exists()
                        ? 'In use by products, so it cannot be deleted.'
                        : null),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageColors::route('/'),
        ];
    }
}
