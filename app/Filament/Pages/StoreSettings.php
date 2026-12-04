<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Support\Settings;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Everything a shop owner changes without a developer: name, logo, contact
 * numbers, delivery charges, order rules and WhatsApp messages.
 *
 * @property-read Schema $form
 */
class StoreSettings extends Page
{
    use HasPageShield;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?string $navigationLabel = 'Store settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Store settings';

    protected static ?string $slug = 'settings';

    protected string $view = 'filament.pages.store-settings';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public function getSubheading(): ?string
    {
        return 'Changes show on the website straight away.';
    }

    public function mount(): void
    {
        $values = [];

        foreach (Settings::KEYS as $key) {
            $values[self::field($key)] = config($key);
        }

        $this->form->fill($values);
    }

    /** "store.contact.phone" → "store__contact__phone", so dotted keys stay flat in the form. */
    public static function field(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('settings')
                    ->persistTabInQueryString()
                    ->contained(false)
                    ->tabs([
                        $this->shopTab(),
                        $this->contactTab(),
                        $this->deliveryTab(),
                        $this->ordersTab(),
                        $this->messagesTab(),
                    ]),
            ]);
    }

    protected function shopTab(): Tab
    {
        return Tab::make('Shop')
            ->icon(Heroicon::OutlinedBuildingStorefront)
            ->schema([
                Section::make('Name & look')
                    ->description('How the shop appears on the website, in the admin and on packing slips.')
                    ->columns(2)
                    ->schema([
                        TextInput::make(self::field('app.name'))->label('Shop name')->required()->maxLength(60),
                        TextInput::make(self::field('store.tagline'))->label('Tagline')->maxLength(120)
                            ->helperText('One line under the name, also used for Google.'),
                        TextInput::make(self::field('store.logo_subtitle'))->label('Small word under the name')->maxLength(20)
                            ->placeholder('Clothing')
                            ->helperText('Shown next to the initials when no logo is uploaded.'),
                        ColorPicker::make(self::field('store.brand_color'))->label('Main colour')
                            ->required()
                            ->regex('/^#[0-9a-fA-F]{6}$/')
                            ->helperText('Buttons, prices and links on the website.'),
                    ]),
                Section::make('Logo')
                    ->description('Optional. Without a logo the website shows the shop initials in a neat badge.')
                    ->columns(3)
                    ->schema([
                        $this->image('store.logo', 'Logo')->helperText('For light backgrounds. Wide PNG or SVG works best.'),
                        $this->image('store.logo_light', 'Light logo')->helperText('White version for the dark footer.'),
                        $this->image('store.favicon', 'Browser icon')->helperText('Square, at least 64 × 64.')->imageAspectRatio('1:1'),
                    ]),
                Section::make('Top bar')
                    ->schema([
                        TextInput::make(self::field('store.announcement'))
                            ->label('Announcement')
                            ->maxLength(120)
                            ->placeholder('e.g. Eid sale – 20% off everything!')
                            ->helperText('The thin bar at the very top of the website. Leave empty to show the free-delivery offer.'),
                    ]),
            ]);
    }

    protected function contactTab(): Tab
    {
        return Tab::make('Contact')
            ->icon(Heroicon::OutlinedPhone)
            ->schema([
                Section::make('How customers reach you')
                    ->columns(2)
                    ->schema([
                        TextInput::make(self::field('store.contact.whatsapp'))
                            ->label('WhatsApp number')
                            ->tel()
                            ->required()
                            ->placeholder('0300 1234567')
                            ->helperText('Orders, chat buttons and the floating WhatsApp icon use this number.')
                            ->formatStateUsing(fn (?string $state): ?string => self::localPhone($state))
                            ->rule(fn () => function (string $attribute, $value, $fail) {
                                if (! Order::isValidPhone((string) $value)) {
                                    $fail('Enter a Pakistani mobile number, e.g. 0300 1234567.');
                                }
                            })
                            ->dehydrateStateUsing(fn (?string $state): string => '92'.substr(Order::normalizePhone((string) $state), 1)),
                        TextInput::make(self::field('store.contact.phone'))->label('Phone shown on the website')->tel()->maxLength(30)
                            ->placeholder('+92 300 1234567'),
                        TextInput::make(self::field('store.contact.email'))->label('Email')->email()->maxLength(150),
                        TextInput::make(self::field('store.contact.hours'))->label('Opening hours')->maxLength(60)
                            ->placeholder('Mon – Sat, 10am – 8pm'),
                        Textarea::make(self::field('store.contact.address'))->label('Shop address')->rows(2)->maxLength(255)->columnSpanFull(),
                    ]),
                Section::make('Social media')
                    ->description('Full links to your pages. Empty ones are hidden.')
                    ->columns(3)
                    ->schema([
                        TextInput::make(self::field('store.social.facebook'))->label('Facebook')->url()->maxLength(255)->placeholder('https://facebook.com/…'),
                        TextInput::make(self::field('store.social.instagram'))->label('Instagram')->url()->maxLength(255)->placeholder('https://instagram.com/…'),
                        TextInput::make(self::field('store.social.tiktok'))->label('TikTok')->url()->maxLength(255)->placeholder('https://tiktok.com/@…'),
                    ]),
            ]);
    }

    protected function deliveryTab(): Tab
    {
        return Tab::make('Delivery')
            ->icon(Heroicon::OutlinedTruck)
            ->schema([
                Section::make('Delivery charges')
                    ->columns(3)
                    ->schema([
                        TextInput::make(self::field('store.shipping.flat_rate'))->label('Delivery charge')
                            ->numeric()->minValue(0)->maxValue(5000)->prefix('Rs')->required(),
                        TextInput::make(self::field('store.shipping.free_over'))->label('Free delivery from')
                            ->numeric()->minValue(0)->prefix('Rs')->required()
                            ->helperText('Orders of this amount or more ship free. 0 = never free.'),
                        TextInput::make(self::field('store.shipping.delivery_days'))->label('Delivery time')->maxLength(40)
                            ->placeholder('3–5 working days')->required(),
                    ]),
                Section::make('Couriers')
                    ->description('Suggested when an order is shipped. Staff can still type any other name.')
                    ->schema([
                        TagsInput::make(self::field('store.couriers'))->label('Courier companies')->placeholder('Add a courier and press Enter')
                            ->reorderable(),
                    ]),
            ]);
    }

    protected function ordersTab(): Tab
    {
        return Tab::make('Orders')
            ->icon(Heroicon::OutlinedShoppingBag)
            ->schema([
                Section::make('Order rules')
                    ->columns(3)
                    ->schema([
                        TextInput::make(self::field('store.order_prefix'))->label('Order number prefix')
                            ->required()->maxLength(5)->regex('/^[A-Za-z]{1,5}$/')
                            ->dehydrateStateUsing(fn (?string $state): string => Str::upper((string) $state))
                            ->helperText('Letters only. New orders look like BJ-10001.'),
                        TextInput::make(self::field('store.cart.max_quantity'))->label('Most pieces of one item per order')
                            ->numeric()->integer()->minValue(1)->maxValue(100)->required(),
                        TextInput::make(self::field('store.checkout.max_orders_per_hour'))->label('Orders per number per hour')
                            ->numeric()->integer()->minValue(1)->maxValue(50)->required()
                            ->helperText('Stops fake or spam orders.'),
                    ]),
                Section::make('Product reviews')
                    ->columns(2)
                    ->schema([
                        Toggle::make(self::field('store.reviews.enabled'))->label('Customers can write reviews'),
                        Toggle::make(self::field('store.reviews.auto_approve'))->label('Show new reviews without approval')
                            ->helperText('Off is safer: you approve each review first.'),
                    ]),
            ]);
    }

    protected function messagesTab(): Tab
    {
        $help = 'You can use {name} {order} {total} {store} {courier} {tracking} {link}.';

        return Tab::make('WhatsApp messages')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->schema([
                Section::make('Ready-made messages')
                    ->description('Staff send these from an order with one click. '.$help)
                    ->schema([
                        Textarea::make(self::field('store.whatsapp_messages.confirm'))->label('Confirm order')->rows(4)->required()->maxLength(1000),
                        Textarea::make(self::field('store.whatsapp_messages.shipped'))->label('Order shipped')->rows(4)->required()->maxLength(1000),
                        Textarea::make(self::field('store.whatsapp_messages.general'))->label('General message')->rows(3)->required()->maxLength(1000),
                    ]),
            ]);
    }

    protected function image(string $key, string $label): FileUpload
    {
        return FileUpload::make(self::field($key))
            ->label($label)
            ->image()
            ->disk('public')
            ->directory('brand')
            ->visibility('public')
            ->maxSize(2048)
            ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp', 'image/svg+xml']);
    }

    /** "923001234567" → "0300 1234567" for editing. */
    protected static function localPhone(?string $number): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $number);

        if (str_starts_with($digits, '92') && strlen($digits) === 12) {
            $digits = '0'.substr($digits, 2);
        }

        return strlen($digits) === 11 ? substr($digits, 0, 4).' '.substr($digits, 4) : $number;
    }

    public function save(): void
    {
        $state = $this->form->getState();
        $values = [];

        foreach (Settings::KEYS as $key) {
            if (array_key_exists($field = self::field($key), $state)) {
                $value = $state[$field];
                $values[$key] = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
            }
        }

        // Numbers are stored as numbers so money() and the cart can use them directly.
        foreach (['store.shipping.flat_rate', 'store.shipping.free_over', 'store.cart.max_quantity', 'store.checkout.max_orders_per_hour'] as $key) {
            $values[$key] = (int) ($values[$key] ?? 0);
        }

        $values['store.couriers'] = array_values(array_filter((array) ($values['store.couriers'] ?? [])));

        Settings::save($values);

        Notification::make()->title('Settings saved')->body('The website now uses the new details.')->success()->send();
    }
}
