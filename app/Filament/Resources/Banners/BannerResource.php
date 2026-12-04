<?php

namespace App\Filament\Resources\Banners;

use App\Filament\Resources\Banners\Pages\CreateBanner;
use App\Filament\Resources\Banners\Pages\EditBanner;
use App\Filament\Resources\Banners\Pages\ListBanners;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Page;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Schema as DbSchema;
use UnitEnum;

/** Slides at the top of the home page. */
class BannerResource extends Resource
{
    protected static ?string $model = Banner::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Home banners';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make('Pictures')
                            ->description('Use clear photos without text on them – the words below are added on top.')
                            ->columns(2)
                            ->schema([
                                FileUpload::make('image')
                                    ->label('Computer picture')
                                    ->required()
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('banners')
                                    ->maxSize(5120)
                                    ->helperText('Wide, about 1920 × 800.'),
                                FileUpload::make('mobile_image')
                                    ->label('Phone picture')
                                    ->image()
                                    ->imageEditor()
                                    ->disk('public')
                                    ->directory('banners')
                                    ->maxSize(5120)
                                    ->helperText('Optional. Tall, about 1080 × 1350. Most visitors use phones.'),
                            ]),
                        Section::make('Words on the banner')
                            ->columns(2)
                            ->schema([
                                TextInput::make('eyebrow')->label('Small line on top')->maxLength(60)->placeholder('e.g. New season'),
                                TextInput::make('title')->required()->maxLength(80)->placeholder('e.g. Eid Collection 2026'),
                                TextInput::make('subtitle')->maxLength(300)->columnSpanFull()
                                    ->placeholder('e.g. Hand-embroidered kurtas for the whole family'),
                                TextInput::make('button_text')->label('Button text')->maxLength(40)->placeholder('Shop now'),
                                TextInput::make('link')
                                    ->label('Button opens')
                                    ->maxLength(255)
                                    ->datalist(fn (): array => self::linkSuggestions())
                                    ->placeholder('/shop')
                                    ->helperText('A page of this website like /collection/eid, or a full link.')
                                    ->rule(fn (): Closure => function (string $attribute, $value, Closure $fail) {
                                        if (filled($value) && ! str_starts_with($value, '/') && ! filter_var($value, FILTER_VALIDATE_URL)) {
                                            $fail('Start with "/" for a page of this website, or paste a full link.');
                                        }
                                    }),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Show')
                            ->schema([
                                Toggle::make('is_active')->label('Show on website')->default(true),
                                DateTimePicker::make('starts_at')->label('From')->seconds(false)->native(false)
                                    ->helperText('Optional – for sales that start later.'),
                                DateTimePicker::make('ends_at')->label('Until')->seconds(false)->native(false)->after('starts_at')
                                    ->helperText('Optional – the banner hides itself after this.'),
                            ]),
                        Section::make('Style')
                            ->schema([
                                ToggleButtons::make('text_position')
                                    ->label('Words')
                                    ->options(['left' => 'Left', 'center' => 'Centre'])
                                    ->icons(['left' => Heroicon::OutlinedBars3BottomLeft, 'center' => Heroicon::OutlinedBars3])
                                    ->default('left')
                                    ->inline()
                                    ->required(),
                                Toggle::make('dark_text')->label('Dark words')
                                    ->helperText('Turn on when the picture is light.'),
                            ]),
                    ]),
            ]);
    }

    /** @return array<string> */
    protected static function linkSuggestions(): array
    {
        $links = ['/shop'];

        foreach (Collection::query()->active()->orderBy('sort_order')->pluck('slug') as $slug) {
            $links[] = '/collection/'.$slug;
        }

        foreach (Category::query()->where('is_active', true)->orderBy('sort_order')->pluck('slug') as $slug) {
            $links[] = '/category/'.$slug;
        }

        if (DbSchema::hasTable('pages')) {
            foreach (Page::query()->where('is_active', true)->pluck('slug') as $slug) {
                $links[] = '/pages/'.$slug;
            }
        }

        return $links;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('image')
                    ->label('')
                    ->disk('public')
                    ->imageHeight(56)
                    ->imageWidth(130),
                TextColumn::make('title')
                    ->weight('semibold')
                    ->searchable()
                    ->description(fn (Banner $record): ?string => $record->subtitle),
                TextColumn::make('status')
                    ->state(fn (Banner $record): string => match (true) {
                        ! $record->is_active => 'Hidden',
                        $record->starts_at?->isFuture() => 'Starts '.$record->starts_at->format('d M'),
                        $record->ends_at?->isPast() => 'Ended',
                        $record->ends_at !== null => 'Until '.$record->ends_at->format('d M'),
                        default => 'Showing',
                    })
                    ->badge()
                    ->color(fn (Banner $record): string => $record->isLive() ? 'success' : 'gray'),
                ToggleColumn::make('is_active')->label('On website'),
            ])
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->emptyStateIcon(Heroicon::OutlinedPhoto)
            ->emptyStateHeading('No banners yet')
            ->emptyStateDescription('Add a big picture for the top of the home page – a new collection, a sale or Eid offers. Without banners the home page shows your featured collection.')
            ->recordActions([
                EditAction::make()->iconButton(),
                DeleteAction::make()->iconButton(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBanners::route('/'),
            'create' => CreateBanner::route('/create'),
            'edit' => EditBanner::route('/{record}/edit'),
        ];
    }
}
