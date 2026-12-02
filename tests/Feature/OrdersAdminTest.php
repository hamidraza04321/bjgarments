<?php

namespace Tests\Feature;

use App\Enums\OrderSource;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Widgets\LatestOrders;
use App\Models\Color;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderEvent;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Models\User;
use App\Support\Cart\Cart;
use App\Support\Orders\OrderException;
use App\Support\Orders\OrderWorkflow;
use App\Support\Orders\PlaceOrder;
use Database\Seeders\CatalogDefaultsSeeder;
use Database\Seeders\RolesAndAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OrdersAdminTest extends TestCase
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
        $this->seed(RolesAndAdminSeeder::class);
        config(['store.shipping.flat_rate' => 250, 'store.shipping.free_over' => 5000]);
        Filament::setCurrentPanel('admin');
    }

    private function admin(string $role = User::SUPER_ADMIN): User
    {
        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    private function variant(int $stock = 3): ProductVariant
    {
        $product = Product::factory()->create(['has_variants' => true, 'price' => 2000, 'cost_price' => 1200]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'size_id' => Size::where('name', 'M')->value('id'),
            'color_id' => Color::where('name', 'Black')->value('id'),
            'stock' => $stock,
        ]);
    }

    private function order(ProductVariant $variant, int $qty = 2, array $options = []): Order
    {
        return app(PlaceOrder::class)->create(
            [['product_id' => $variant->product_id, 'variant_id' => $variant->id, 'quantity' => $qty]],
            self::CUSTOMER,
            PaymentMethod::CashOnDelivery,
            $options,
        );
    }

    // ---------- Workflow ----------

    public function test_order_moves_through_the_happy_path(): void
    {
        $user = $this->admin();
        $order = $this->order($this->variant());
        $flow = app(OrderWorkflow::class);

        $flow->move($order, OrderStatus::Confirmed, $user);
        $flow->move($order, OrderStatus::Shipped, $user, ['courier' => 'TCS', 'tracking_number' => 'T-1']);
        $flow->move($order, OrderStatus::Delivered, $user);

        $order->refresh();
        $this->assertSame(OrderStatus::Delivered, $order->status);
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('TCS', $order->courier);
        $this->assertNotNull($order->confirmed_at);
        $this->assertNotNull($order->delivered_at);
        $this->assertSame(4, $order->events()->count()); // placed + 3 moves
    }

    public function test_steps_cannot_be_skipped_or_repeated(): void
    {
        $order = $this->order($this->variant());

        $this->expectException(OrderException::class);
        app(OrderWorkflow::class)->move($order, OrderStatus::Delivered);
    }

    public function test_cancel_puts_stock_back_only_once(): void
    {
        $variant = $this->variant(stock: 3);
        $order = $this->order($variant, qty: 2);
        $this->assertSame(1, $variant->fresh()->stock);

        app(OrderWorkflow::class)->move($order, OrderStatus::Cancelled, null, ['note' => 'No answer']);
        $this->assertSame(3, $variant->fresh()->stock);

        try {
            app(OrderWorkflow::class)->move($order, OrderStatus::Cancelled);
        } catch (OrderException) {
            // expected: already cancelled
        }

        $this->assertSame(3, $variant->fresh()->stock);
    }

    public function test_return_can_skip_restock_for_damaged_items(): void
    {
        $variant = $this->variant(stock: 3);
        $order = $this->order($variant, qty: 1);
        $flow = app(OrderWorkflow::class);

        $flow->move($order, OrderStatus::Confirmed);
        $flow->move($order, OrderStatus::Shipped, null, ['courier' => 'TCS']);
        $flow->move($order, OrderStatus::Returned, null, ['note' => 'Torn', 'restock' => false]);

        $this->assertSame(2, $variant->fresh()->stock);
        $this->assertNotNull($order->fresh()->returned_at);
    }

    // ---------- Placing orders ----------

    public function test_staff_order_links_customer_and_can_start_confirmed(): void
    {
        $user = $this->admin();
        $order = $this->order($this->variant(), qty: 1, options: [
            'source' => OrderSource::WhatsApp,
            'user' => $user,
            'discount' => 200,
            'shipping' => 0,
            'confirmed' => true,
        ]);

        $this->assertSame(OrderStatus::Confirmed, $order->status);
        $this->assertSame(OrderSource::WhatsApp, $order->source);
        $this->assertSame($user->id, $order->created_by);
        $this->assertEquals(1800, (float) $order->total);
        $this->assertSame('03001234567', $order->customer->phone);

        // A second order from the same number reuses the customer.
        $this->order($this->variant(), qty: 1);
        $this->assertSame(1, Customer::count());
        $this->assertSame(2, Customer::withStats()->first()->orders_count);
    }

    public function test_staff_order_cannot_sell_more_than_stock(): void
    {
        $variant = $this->variant(stock: 1);

        $this->expectException(OrderException::class);
        $this->order($variant, qty: 2);
    }

    public function test_blocked_customer_cannot_check_out_online(): void
    {
        Customer::factory()->blocked()->create(['phone' => '03001234567']);
        $variant = $this->variant();
        app(Cart::class)->add($variant->product, $variant, 1);

        $this->expectException(OrderException::class);
        app(PlaceOrder::class)(self::CUSTOMER, PaymentMethod::CashOnDelivery);
    }

    public function test_website_order_alerts_order_staff(): void
    {
        $staff = User::factory()->create()->assignRole('order_staff');
        $variant = $this->variant();
        app(Cart::class)->add($variant->product, $variant, 1);

        app(PlaceOrder::class)(self::CUSTOMER, PaymentMethod::CashOnDelivery);

        $this->assertSame(1, $staff->notifications()->count());
    }

    // ---------- Admin screens ----------

    public function test_order_pages_render_and_actions_work(): void
    {
        $this->admin();
        $variant = $this->variant(stock: 3);
        $order = $this->order($variant, qty: 1);

        Livewire::test(ListOrders::class)->assertCanSeeTableRecords([$order]);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertSee($order->order_number)
            ->callAction('confirm')
            ->assertHasNoActionErrors()
            ->callAction('ship', data: ['courier' => 'Leopards', 'tracking_number' => 'LP-9'])
            ->assertHasNoActionErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Shipped, $order->status);
        $this->assertSame('LP-9', $order->tracking_number);

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('addNote', data: ['note' => 'Rider will call at 5pm'])
            ->assertHasNoActionErrors();

        $this->assertTrue($order->events()->where('type', OrderEvent::NOTE)->exists());
    }

    public function test_cancel_needs_a_reason(): void
    {
        $this->admin();
        $order = $this->order($this->variant());

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('cancel', data: ['note' => ''])
            ->assertHasActionErrors(['note' => 'required']);

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_create_order_page_loads(): void
    {
        $this->admin();

        $this->get('/admin/orders/create')->assertOk()->assertSee('Mobile number');
    }

    public function test_print_slips(): void
    {
        $this->admin('order_staff');
        $order = $this->order($this->variant());

        $this->get('/admin/print/orders?ids='.$order->id)
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Model Town');
    }

    public function test_customers_screens(): void
    {
        $this->admin();
        $order = $this->order($this->variant());
        $customer = $order->customer;

        Livewire::test(ListCustomers::class)->assertCanSeeTableRecords([$customer]);

        Livewire::test(EditCustomer::class, ['record' => $customer->getRouteKey()])
            ->fillForm(['is_blocked' => true, 'blocked_reason' => 'Fake orders'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($customer->fresh()->is_blocked);
    }

    public function test_order_staff_can_handle_orders_but_not_products(): void
    {
        $this->admin('order_staff');

        $this->get('/admin/orders')->assertOk();
        $this->get('/admin/customers')->assertOk();
        $this->get('/admin/products/create')->assertForbidden();
    }

    public function test_dashboard_shows_latest_orders(): void
    {
        $this->admin('manager');
        $order = $this->order($this->variant());

        $this->get('/admin')->assertOk();
        Livewire::test(LatestOrders::class)
            ->assertSee('Latest orders')
            ->assertCanSeeTableRecords([$order]);
    }
}
