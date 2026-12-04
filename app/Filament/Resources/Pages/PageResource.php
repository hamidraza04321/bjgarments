<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use UnitEnum;

/** About us, return policy, delivery info and other text pages. */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Info pages';

    protected static ?string $modelLabel = 'page';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(3)
            ->components([
                Group::make()
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        Section::make()
                            ->schema([
                                TextInput::make('title')
                                    ->required()
                                    ->maxLength(120)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, string $operation) {
                                        if ($operation === 'create' && blank($get('slug'))) {
                                            $set('slug', Str::slug((string) $state));
                                        }
                                    }),
                                RichEditor::make('content')
                                    ->label('Text')
                                    ->toolbarButtons([
                                        ['bold', 'italic', 'link'],
                                        ['h2', 'h3'],
                                        ['bulletList', 'orderedList', 'blockquote'],
                                        ['undo', 'redo'],
                                    ])
                                    ->helperText(new HtmlString('These words fill themselves in from Store settings: <code>{store}</code> <code>{phone}</code> <code>{whatsapp}</code> <code>{email}</code> <code>{address}</code> <code>{delivery_days}</code> <code>{delivery_charge}</code> <code>{free_delivery}</code>')),
                            ]),
                    ]),
                Group::make()
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        Section::make('Show')
                            ->schema([
                                Toggle::make('is_active')->label('Published')->default(true),
                                Toggle::make('show_in_footer')->label('Link in website footer')->default(true),
                            ]),
                        Section::make('Address & Google')
                            ->schema([
                                TextInput::make('slug')
                                    ->label('Web address')
                                    ->prefix('/pages/')
                                    ->required()
                                    ->maxLength(120)
                                    ->alphaDash()
                                    ->unique(ignoreRecord: true),
                                Textarea::make('meta_description')
                                    ->label('Google description')
                                    ->rows(3)
                                    ->maxLength(300)
                                    ->helperText('One or two sentences shown under the title in Google.'),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->weight('semibold')
                    ->searchable()
                    ->description(fn (Page $record): string => '/pages/'.$record->slug),
                TextColumn::make('updated_at')->label('Last changed')->since(),
                ToggleColumn::make('show_in_footer')->label('In footer'),
                ToggleColumn::make('is_active')->label('Published'),
            ])
            ->recordActions([
                EditAction::make()->iconButton(),
                ActionGroup::make([
                    Action::make('open')
                        ->label('See on website')
                        ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                        ->visible(fn (Page $record): bool => $record->is_active)
                        ->url(fn (Page $record): string => route('page', $record), shouldOpenInNewTab: true),
                    DeleteAction::make(),
                ]),
            ])
            ->emptyStateIcon(Heroicon::OutlinedDocumentText)
            ->emptyStateHeading('No pages yet')
            ->emptyStateDescription('Add About us, Return policy and Delivery information pages – customers look for them before buying.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'create' => CreatePage::route('/create'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
