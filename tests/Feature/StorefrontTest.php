<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Store\AddToCart;
use App\Livewire\Store\CartPage;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\ProductBrowser;
use App\Livewire\Store\TrackOrder;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Support\Cart\Cart;
use App\Support\Orders\OrderException;
use App\Support\Orders\PlaceOrder;
use App\Enums\PaymentMethod;
use App\Support\StoreMetrics;
use Database\Seeders\CatalogDefaultsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Livewire;
use Tests\TestCase;

class StorefrontTest extends TestCase
{
    use RefreshDatabase;

    private const CUSTOMER = [
        'customer_name' => 'Ayesha Khan',
        'phone' => '0300 1234567',
        'email' => '',
        'city' => 'Lahore',
        'address' => 'House 12, Street 4, Model Town',
        'notes' => '',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogDefaultsSeeder::class);
        RateLimiter::clear('checkout:ip:127.0.0.1');
        config([
            'store.shipping.flat_rate' => 250,
            'store.shipping.free_over' => 5000,
        ]);
    }

    private function cart(): Cart
    {
        return app(Cart::class);
    }

    /** A product with sizes M/L in Black, with the given stock per variant. */
    private function productWithVariants(int $stock = 3): Product
    {
        $product = Product::factory()->create(['has_variants' => true, 'price' => 2000]);
        $black = Color::where('name', 'Black')->first();

        foreach (['M', 'L'] as $name) {
            ProductVariant::create([
                'product_id' => $product->id,
                'size_id' => Size::where('name', $name)->value('id'),
                'color_id' => $black->id,
                'stock' => $stock,
            ]);
        }

        return $product->fresh('variants.size', 'variants.color');
    }

    // ---------- Pages ----------

    public function test_store_pages_load(): void
    {
        $category = Category::factory()->create(['name' => 'Men']);
        $collection = Collection::factory()->create(['is_active' => true]);
        $product = Product::factory()->for($category)->create(['name' => 'Linen Kurta']);
        $collection->products()->attach($product);

        $this->get('/')->assertOk()->assertSee('Linen Kurta');
        $this->get('/shop')->assertOk()->assertSee('Linen Kurta');
        $this->get('/shop?q=linen')->assertOk()->assertSee('Linen Kurta');
        $this->get(route('category', $category))->assertOk()->assertSee('Linen Kurta');
        $this->get(route('collection', $collection))->assertOk()->assertSee('Linen Kurta');
        $this->get(route('product', $product))->assertOk()->assertSee('Linen Kurta')->assertSee('application/ld+json', false);
        $this->get('/cart')->assertOk();
        $this->get('/track-order')->assertOk();
    }

    public function test_hidden_products_and_categories_are_not_found(): void
    {
        $product = Product::factory()->create(['is_active' => false]);
        $category = Category::factory()->create(['is_active' => false]);

        $this->get(route('product', $product))->assertNotFound();
        $this->get(route('category', $category))->assertNotFound();
        $this->get('/shop')->assertDontSee($product->name);
    }

    public function test_checkout_with_an_empty_cart_goes_back_to_the_cart(): void
    {
        $this->get('/checkout')->assertRedirect(route('cart'));
    }

    public function test_shop_filters_by_size_and_price(): void
    {
        $withSizes = $this->productWithVariants();
        $plain = Product::factory()->create(['price' => 900]);

        Livewire::test(ProductBrowser::class)
            ->assertSee($withSizes->name)
            ->assertSee($plain->name)
            ->set('sizes', [Size::where('name', 'M')->value('id')])
            ->assertSee($withSizes->name)
            ->assertDontSee($plain->name)
            ->set('sizes', [])
            ->set('max', '1000')
            ->assertSee($plain->name)
            ->assertDontSee($withSizes->name);
    }

    // ---------- Cart ----------

    public function test_a_product_with_sizes_needs_a_size_before_adding(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->cart()->add($this->productWithVariants(), null);
    }

    public function test_cart_never_holds_more_than_the_stock(): void
    {
        $product = $this->productWithVariants(stock: 2);
        $variant = $product->variants->first();

        $this->assertSame(2, $this->cart()->add($product, $variant, 5));
        $this->assertSame(2, $this->cart()->add($product, $variant, 1));
        $this->assertSame(2, $this->cart()->count());
    }

    public function test_cart_totals_and_free_delivery(): void
    {
        $product = Product::factory()->create(['price' => 2000, 'stock' => 10]);

        $this->cart()->add($product, null, 1);
        $this->assertEquals(2000, $this->cart()->subtotal());
        $this->assertEquals(250, $this->cart()->shipping());
        $this->assertEquals(2250, $this->cart()->total());

        $this->cart()->add($product, null, 2);
        $this->assertEquals(6000, $this->cart()->subtotal());
        $this->assertEquals(0, $this->cart()->shipping());
    }

    public function test_hidden_products_drop_out_of_the_cart(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->cart()->add($product, null);

        $product->update(['is_active' => false]);
        app()->forgetScopedInstances();

        $this->assertTrue($this->cart()->isEmpty());
    }

    public function test_add_to_cart_component_adds_the_chosen_variant(): void
    {
        $product = $this->productWithVariants();
        $variant = $product->variants->first();

        Livewire::test(AddToCart::class, ['product' => $product])
            ->call('add', $variant->id, 2)
            ->assertDispatched('cart-updated')
            ->assertDispatched('open-cart');

        $this->assertSame(2, $this->cart()->quantityOf(Cart::key($product->id, $variant->id)));
    }

    public function test_cart_page_changes_quantities(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        $this->cart()->add($product, null, 1);
        $key = Cart::key($product->id, null);

        Livewire::test(CartPage::class)
            ->call('increment', $key)
            ->assertDispatched('cart-updated');
        $this->assertSame(2, $this->cart()->quantityOf($key));

        Livewire::test(CartPage::class)->call('remove', $key);
        $this->assertTrue($this->cart()->isEmpty());
    }

    // ---------- Checkout ----------

    public function test_customer_can_place_a_cash_on_delivery_order(): void
    {
        $product = $this->productWithVariants(stock: 3);
        $variant = $product->variants->first();
        $this->cart()->add($product, $variant, 2);

        $component = Livewire::test(Checkout::class);
        foreach (self::CUSTOMER as $field => $value) {
            $component->set($field, $value);
        }
        $component->call('placeOrder')->assertHasNoErrors();

        $order = Order::with('items')->sole();
        $component->assertRedirect(route('order.placed', $order));

        $this->assertSame('BJ-'.(10000 + $order->id), $order->order_number);
        $this->assertSame('03001234567', $order->phone);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(PaymentMethod::CashOnDelivery, $order->payment_method);
        $this->assertEquals(4000, $order->subtotal);
        $this->assertEquals(250, $order->shipping);
        $this->assertEquals(4250, $order->total);
        $this->assertSame('M / Black', $order->items->first()->variant_label);

        $this->assertSame(1, $variant->fresh()->stock);
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertTrue($this->cart()->isEmpty());

        // Only this browser sees the thank-you page.
        $this->get(route('order.placed', $order))->assertOk()->assertSee($order->order_number);
        $this->flushSession();
        $this->get(route('order.placed', $order))->assertNotFound();
    }

    public function test_checkout_checks_the_phone_number(): void
    {
        $this->cart()->add(Product::factory()->create(['stock' => 5]), null);

        $component = Livewire::test(Checkout::class);
        foreach (array_merge(self::CUSTOMER, ['phone' => '12345']) as $field => $value) {
            $component->set($field, $value);
        }

        $component->call('placeOrder')->assertHasErrors('phone');
        $this->assertSame(0, Order::count());
    }

    public function test_order_is_refused_when_stock_ran_out_meanwhile(): void
    {
        $product = Product::factory()->create(['stock' => 2]);
        $this->cart()->add($product, null, 2);
        $product->update(['stock' => 1]);
        app()->forgetScopedInstances();

        try {
            app(PlaceOrder::class)(self::CUSTOMER, PaymentMethod::CashOnDelivery);
            $this->fail('Order should have been refused.');
        } catch (OrderException $e) {
            $this->assertStringContainsString('only 1 left', $e->getMessage());
        }

        $this->assertSame(0, Order::count());
        $this->assertSame(1, $product->fresh()->stock);
    }

    public function test_too_many_orders_from_one_phone_are_blocked(): void
    {
        config(['store.checkout.max_orders_per_hour' => 1]);
        RateLimiter::hit('checkout:phone:03001234567', 3600);
        $this->cart()->add(Product::factory()->create(['stock' => 5]), null);

        $component = Livewire::test(Checkout::class);
        foreach (self::CUSTOMER as $field => $value) {
            $component->set($field, $value);
        }

        $component->call('placeOrder')->assertHasErrors('order');
        $this->assertSame(0, Order::count());
        RateLimiter::clear('checkout:phone:03001234567');
    }

    // ---------- Tracking & dashboard ----------

    public function test_order_can_be_tracked_with_number_and_phone_only(): void
    {
        $this->cart()->add(Product::factory()->create(['stock' => 5]), null);
        $order = app(PlaceOrder::class)(self::CUSTOMER, PaymentMethod::CashOnDelivery);
        RateLimiter::clear('track-order:127.0.0.1');

        Livewire::test(TrackOrder::class)
            ->set('orderNumber', strtolower($order->order_number))
            ->set('phone', '0300-1234567')
            ->call('track')
            ->assertHasNoErrors()
            ->assertSet('orderId', $order->id)
            ->assertSee('Pending');

        Livewire::test(TrackOrder::class)
            ->set('orderNumber', $order->order_number)
            ->set('phone', '03119999999')
            ->call('track')
            ->assertHasErrors('orderNumber')
            ->assertSet('orderId', null);
    }

    public function test_dashboard_metrics_count_website_orders(): void
    {
        $this->cart()->add(Product::factory()->create(['price' => 3000, 'stock' => 5]), null);
        app(PlaceOrder::class)(self::CUSTOMER, PaymentMethod::CashOnDelivery);

        $metrics = new StoreMetrics;
        $this->assertEquals(3250, $metrics->salesToday());
        $this->assertSame(1, $metrics->ordersToday());
        $this->assertSame(1, $metrics->pendingOrders());
        $this->assertSame(1, $metrics->customersCount());
        $this->assertSame(1, $metrics->newCustomersThisMonth());
        $this->assertEquals(3250, array_sum($metrics->dailySales()));

        Order::query()->update(['status' => OrderStatus::Cancelled]);
        $this->assertEquals(0, $metrics->salesToday());
    }
}
