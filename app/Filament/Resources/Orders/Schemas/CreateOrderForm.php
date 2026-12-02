<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\OrderSource;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Cart\Cart;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * Form for entering a WhatsApp / phone / walk-in order by hand.
 */
class CreateOrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make('Customer')
                        ->icon(Heroicon::OutlinedUser)
                        ->description('Type the mobile number first – a returning customer\'s details fill in by themselves.')
                        ->columns(2)
                        ->schema([
                            OrderForm::phoneField()
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn (?string $state, Get $get, Set $set) => self::fillCustomer($state, $get, $set))
                                ->hint(fn (?string $state): ?HtmlString => self::customerHint($state)),
                            ...array_slice(OrderForm::customerFields(withNotes: false), 0, 1),
                            ...array_slice(OrderForm::customerFields(withNotes: false), 2),
                        ]),

                    Section::make('Items')
                        ->icon(Heroicon::OutlinedShoppingBag)
                        ->schema([
                            Repeater::make('lines')
                                ->hiddenLabel()
                                ->addActionLabel('Add another item')
                                ->minItems(1)
                                ->defaultItems(1)
                                ->reorderable(false)
                                ->live()
                                ->columns(12)
                                ->schema([
                                    Select::make('product_id')
                                        ->label('Product')
                                        ->required()
                                        ->searchable()
                                        ->native(false)
                                        ->placeholder('Search by name or SKU')
                                        ->getSearchResultsUsing(fn (string $search): array => self::searchProducts($search))
                                        ->options(fn (): array => self::searchProducts(''))
                                        ->getOptionLabelUsing(fn ($value): ?string => Product::find($value)?->name)
                                        ->live()
                                        ->afterStateUpdated(fn (Set $set) => $set('variant_id', null))
                                        ->columnSpan(['default' => 12, 'md' => 6]),
                                    Select::make('variant_id')
                                        ->label('Size / colour')
                                        ->native(false)
                                        ->options(fn (Get $get): array => self::variantOptions($get('product_id')))
                                        ->disableOptionWhen(fn (string $value): bool => (ProductVariant::find($value)?->stock ?? 0) < 1 && (ProductVariant::find($value)?->product?->track_stock ?? false))
                                        ->visible(fn (Get $get): bool => (bool) Product::find($get('product_id'))?->has_variants)
                                        ->required(fn (Get $get): bool => (bool) Product::find($get('product_id'))?->has_variants)
                                        ->live()
                                        ->columnSpan(['default' => 8, 'md' => 4]),
                                    TextInput::make('quantity')
                                        ->label('Qty')
                                        ->numeric()
                                        ->integer()
                                        ->minValue(1)
                                        ->default(1)
                                        ->required()
                                        ->live(onBlur: true)
                                        ->columnSpan(['default' => 4, 'md' => 2]),
                                    TextEntry::make('line_hint')
                                        ->hiddenLabel()
                                        ->state(fn (Get $get): ?string => self::lineHint($get('product_id'), $get('variant_id'), (int) $get('quantity')))
                                        ->color('gray')
                                        ->size('sm')
                                        ->columnSpanFull(),
                                ]),
                        ]),
                ])->columnSpan(['lg' => 2]),

                Group::make([
                    Section::make('Order')
                        ->icon(Heroicon::OutlinedClipboardDocumentList)
                        ->schema([
                            Select::make('source')
                                ->label('Order came from')
                                ->options(collect(OrderSource::manual())->mapWithKeys(fn (OrderSource $source) => [$source->value => $source->getLabel()]))
                                ->default(OrderSource::WhatsApp->value)
                                ->required()
                                ->native(false),
                            TextInput::make('shipping')
                                ->label('Delivery charge')
                                ->numeric()
                                ->minValue(0)
                                ->prefix(config('store.currency'))
                                ->placeholder('Automatic')
                                ->helperText('Leave empty to use the normal delivery charge.')
                                ->live(onBlur: true),
                            TextInput::make('discount')
                                ->numeric()
                                ->minValue(0)
                                ->default(0)
                                ->prefix(config('store.currency'))
                                ->live(onBlur: true),
                            TextEntry::make('summary')
                                ->hiddenLabel()
                                ->state(fn (Get $get): HtmlString => self::summary($get))
                                ->html(),
                            Toggle::make('confirmed')
                                ->label('Customer already confirmed')
                                ->helperText('Skips the "To confirm" step.')
                                ->default(true),
                        ]),
                    Section::make('Notes')
                        ->icon(Heroicon::OutlinedChatBubbleBottomCenterText)
                        ->schema([
                            Textarea::make('notes')->label('From the customer')->rows(2)->maxLength(500),
                            Textarea::make('admin_notes')->label('Staff notes')->rows(2)->placeholder('Only staff can see this'),
                        ]),
                ]),
            ]);
    }

    /** @return array<int, string> */
    protected static function searchProducts(string $search): array
    {
        return Product::query()
            ->active()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%")))
            ->orderBy('name')
            ->limit(25)
            ->get()
            ->mapWithKeys(fn (Product $product) => [
                $product->id => $product->name.' · '.money($product->price).($product->track_stock ? " · {$product->stock} in stock" : ''),
            ])
            ->all();
    }

    /** @return array<int, string> */
    protected static function variantOptions($productId): array
    {
        if (! $productId) {
            return [];
        }

        return ProductVariant::query()
            ->with('size', 'color', 'product')
            ->where('product_id', $productId)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->mapWithKeys(fn (ProductVariant $variant) => [
                $variant->id => $variant->label().($variant->product->track_stock ? ($variant->stock > 0 ? " — {$variant->stock} left" : ' — sold out') : ''),
            ])
            ->all();
    }

    protected static function lineHint($productId, $variantId, int $quantity): ?string
    {
        $product = $productId ? Product::find($productId) : null;

        if (! $product) {
            return null;
        }

        $variant = $variantId ? ProductVariant::find($variantId) : null;
        $price = $variant?->price !== null ? (float) $variant->price : (float) $product->price;
        $stock = $product->track_stock ? ($variant ? $variant->stock : ($product->has_variants ? null : $product->stock)) : null;
        $line = max(1, $quantity).' × '.money($price).' = '.money($price * max(1, $quantity));

        if ($stock !== null && $quantity > $stock) {
            return $line." · only {$stock} in stock";
        }

        return $line;
    }

    protected static function summary(Get $get): HtmlString
    {
        $subtotal = 0.0;

        foreach ((array) $get('lines') as $line) {
            $product = ($line['product_id'] ?? null) ? Product::find($line['product_id']) : null;

            if (! $product) {
                continue;
            }

            $variant = ($line['variant_id'] ?? null) ? ProductVariant::find($line['variant_id']) : null;
            $price = $variant?->price !== null ? (float) $variant->price : (float) $product->price;
            $subtotal += $price * max(1, (int) ($line['quantity'] ?? 1));
        }

        $discount = min($subtotal, max(0, (float) $get('discount')));
        $shipping = filled($get('shipping')) ? max(0, (float) $get('shipping')) : Cart::shippingFor($subtotal - $discount);
        $total = $subtotal - $discount + $shipping;

        $row = fn (string $label, string $value, bool $strong = false) => '<div class="bj-sum-row'.($strong ? ' bj-sum-total' : '').'"><span>'.e($label).'</span><span>'.e($value).'</span></div>';

        return new HtmlString('<div class="bj-sum">'
            .$row('Items', money($subtotal))
            .($discount > 0 ? $row('Discount', '− '.money($discount)) : '')
            .$row('Delivery', $shipping > 0 ? money($shipping) : 'Free')
            .$row('Collect on delivery', money($total), true)
            .'</div>');
    }

    protected static function fillCustomer(?string $phone, Get $get, Set $set): void
    {
        if (! $phone || ! Order::isValidPhone($phone)) {
            return;
        }

        $customer = Customer::query()->where('phone', Order::normalizePhone($phone))->first();

        if (! $customer) {
            return;
        }

        foreach (['customer_name' => 'name', 'email' => 'email', 'city' => 'city', 'address' => 'address'] as $field => $attribute) {
            if (blank($get($field)) && filled($customer->{$attribute})) {
                $set($field, $customer->{$attribute});
            }
        }
    }

    protected static function customerHint(?string $phone): ?HtmlString
    {
        if (! $phone || ! Order::isValidPhone($phone)) {
            return null;
        }

        $customer = Customer::query()->withStats()->where('phone', Order::normalizePhone($phone))->first();

        if (! $customer) {
            return new HtmlString('<span class="bj-text-green">New customer</span>');
        }

        if ($customer->is_blocked) {
            return new HtmlString('<span class="bj-text-red">Blocked customer'.($customer->blocked_reason ? ': '.e($customer->blocked_reason) : '').'</span>');
        }

        return new HtmlString(e("Returning customer · {$customer->orders_count} orders, {$customer->delivered_count} delivered"));
    }
}
