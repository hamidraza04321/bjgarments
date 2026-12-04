<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Filament\Pages\StoreSettings;
use App\Filament\Resources\Coupons\Pages\CreateCoupon;
use App\Filament\Resources\Reviews\Pages\ListReviews;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\ProductReviews;
use App\Models\Banner;
use App\Models\Color;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\Size;
use App\Models\User;
use App\Support\Cart\Cart;
use App\Support\Orders\OrderException;
use App\Support\Orders\OrderWorkflow;
use App\Support\Orders\PlaceOrder;
use App\Support\Settings;
use Database\Seeders\CatalogDefaultsSeeder;
use Database\Seeders\PagesSeeder;
use Database\Seeders\RolesAndAdminSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;
use Tests\TestCase;

class WebsiteContentTest extends TestCase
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
        RateLimiter::clear('coupon:127.0.0.1');
        RateLimiter::clear('review:127.0.0.1');
        Filament::setCurrentPanel('admin');
    }

    private function admin(string $role = User::SUPER_ADMIN): User
    {
        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    private function variant(int $price = 2000, int $stock = 5): ProductVariant
    {
        $product = Product::factory()->create(['has_variants' => true, 'price' => $price]);

        return ProductVariant::create([
            'product_id' => $product->id,
            'size_id' => Size::where('name', 'M')->value('id'),
            'color_id' => Color::where('name', 'Black')->value('id'),
            'stock' => $stock,
        ]);
    }

    private function cartWith(ProductVariant $variant, int $qty = 1): Cart
    {
        $cart = app(Cart::class);
        $cart->add($variant->product, $variant, $qty);

        return $cart;
    }

    // ---------- Settings ----------

    public function test_saved_settings_override_config_everywhere(): void
    {
        Settings::save([
            'app.name' => 'Moon Fabrics',
            'store.contact.whatsapp' => '923331112222',
            'store.shipping.flat_rate' => 300,
            'not.allowed' => 'x',
        ]);

        $this->assertSame('Moon Fabrics', config('app.name'));
        $this->assertSame(300, config('store.shipping.flat_rate'));
        $this->assertNull(config('not.allowed'));
        $this->assertStringContainsString('wa.me/923331112222', whatsapp_link());

        $this->get('/')->assertOk()->assertSee('Moon Fabrics');
    }

    public function test_settings_page_saves_and_normalises_values(): void
    {
        $this->admin();

        Livewire::test(StoreSettings::class)
            ->fillForm([
                'app__name' => 'BJ Garments',
                'store__contact__whatsapp' => '0300 7654321',
                'store__order_prefix' => 'bjg',
                'store__shipping__flat_rate' => '200',
                'store__announcement' => '  Eid sale – 20% off  ',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('923007654321', config('store.contact.whatsapp'));
        $this->assertSame('BJG', config('store.order_prefix'));
        $this->assertSame(200, config('store.shipping.flat_rate'));
        $this->assertSame('Eid sale – 20% off', config('store.announcement'));
        $this->get('/')->assertSee('Eid sale – 20% off');
    }

    public function test_settings_page_rejects_a_bad_whatsapp_number(): void
    {
        $this->admin();

        Livewire::test(StoreSettings::class)
            ->fillForm(['store__contact__whatsapp' => '12345'])
            ->call('save')
            ->assertHasFormErrors(['store__contact__whatsapp']);
    }

    public function test_order_staff_cannot_open_settings(): void
    {
        $this->admin('order_staff');

        $this->get('/admin/settings')->assertForbidden();
    }

    // ---------- Banners ----------

    public function test_home_shows_only_live_banners(): void
    {
        Banner::create(['title' => 'Eid Sale Live', 'image' => 'banners/a.jpg', 'link' => '/shop']);
        Banner::create(['title' => 'Old Sale', 'image' => 'banners/b.jpg', 'ends_at' => now()->subDay()]);
        Banner::create(['title' => 'Hidden One', 'image' => 'banners/c.jpg', 'is_active' => false]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Eid Sale Live')
            ->assertDontSee('Old Sale')
            ->assertDontSee('Hidden One');
    }

    // ---------- Coupons ----------

    public function test_percent_coupon_with_cap_and_minimum(): void
    {
        $coupon = Coupon::create(['code' => 'eid20', 'type' => CouponType::Percent, 'value' => 20, 'max_discount' => 500, 'min_subtotal' => 3000]);
        $this->assertSame('EID20', $coupon->code);

        $cart = $this->cartWith($this->variant(price: 2000));

        try {
            $cart->applyCoupon('eid20');
            $this->fail('Minimum order was not checked.');
        } catch (OrderException $e) {
            $this->assertStringContainsString('more to use this code', $e->getMessage());
        }

        $cart->add($cart->lines()->first()->product, $cart->lines()->first()->variant, 1); // Rs 4,000
        $cart->applyCoupon(' Eid20 ');

        $this->assertEquals(500, $cart->discount()); // 20% = 800, capped at 500
        $this->assertEquals(250, $cart->shipping());
        $this->assertEquals(3750, $cart->total());
    }

    public function test_coupon_is_saved_on_the_order_and_counts_uses(): void
    {
        Coupon::create(['code' => 'ONCE', 'type' => CouponType::Fixed, 'value' => 300, 'usage_limit' => 1]);
        $this->cartWith($this->variant())->applyCoupon('ONCE');

        $order = app(PlaceOrder::class)(self::CUSTOMER, PaymentMethod::CashOnDelivery);

        $this->assertSame('ONCE', $order->coupon_code);
        $this->assertEquals(300, (float) $order->discount);
        $this->assertEquals(2000 - 300 + 250, (float) $order->total);

        // Used up now.
        $this->expectException(OrderException::class);
        $this->cartWith($this->variant())->applyCoupon('ONCE');
    }

    public function test_cancelled_order_gives_the_use_back(): void
    {
        $coupon = Coupon::create(['code' => 'ONCE', 'type' => CouponType::Fixed, 'value' => 300, 'usage_limit' => 1]);
        $this->cartWith($this->variant())->applyCoupon('ONCE');
        $order = app(PlaceOrder::class)(self::CUSTOMER, PaymentMethod::CashOnDelivery);

        app(OrderWorkflow::class)->move($order, OrderStatus::Cancelled, null, ['note' => 'test']);

        $this->assertSame(0, $coupon->uses()->count());
    }

    public function test_first_order_coupon_is_refused_for_a_returning_number(): void
    {
        Coupon::create(['code' => 'WELCOME', 'type' => CouponType::Percent, 'value' => 10, 'first_order_only' => true]);
        Order::factory()->create(['phone' => '03001234567']);

        $this->cartWith($this->variant())->applyCoupon('WELCOME'); // no number known yet

        $this->expectException(OrderException::class);
        $this->expectExceptionMessage('first orders only');
        app(PlaceOrder::class)(self::CUSTOMER, PaymentMethod::CashOnDelivery);
    }

    public function test_free_delivery_coupon(): void
    {
        Coupon::create(['code' => 'SHIPFREE', 'type' => CouponType::FreeShipping, 'value' => 0]);
        $cart = $this->cartWith($this->variant());
        $cart->applyCoupon('SHIPFREE');

        $this->assertEquals(0, $cart->shipping());
        $this->assertEquals(2000, $cart->total());
    }

    public function test_checkout_applies_and_removes_a_code(): void
    {
        Coupon::create(['code' => 'SAVE10', 'type' => CouponType::Percent, 'value' => 10]);
        $this->cartWith($this->variant());

        Livewire::test(Checkout::class)
            ->set('couponCode', 'nope')
            ->call('applyCoupon')
            ->assertHasErrors('couponCode')
            ->set('couponCode', 'save10')
            ->call('applyCoupon')
            ->assertHasNoErrors()
            ->assertSee('Discount (SAVE10)')
            ->call('removeCoupon')
            ->assertDontSee('Discount (SAVE10)');
    }

    public function test_admin_can_create_a_coupon(): void
    {
        $this->admin('manager');

        Livewire::test(CreateCoupon::class)
            ->fillForm(['code' => 'insta15', 'type' => 'percent', 'value' => 15, 'per_customer_limit' => 1])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(Coupon::where('code', 'INSTA15')->exists());
    }

    // ---------- Reviews ----------

    public function test_review_waits_for_approval_then_updates_the_stars(): void
    {
        $variant = $this->variant();
        $product = $variant->product;

        Livewire::test(ProductReviews::class, ['product' => $product])
            ->set('rating', 4)
            ->set('name', 'Sana Ali')
            ->set('phone', '0321 5556677')
            ->set('body', 'Lovely fabric and neat stitching.')
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $review = Review::firstOrFail();
        $this->assertFalse($review->is_approved);
        $this->assertSame(0, $product->fresh()->rating_count);

        $review->update(['is_approved' => true]);
        $this->assertSame(1, $product->fresh()->rating_count);
        $this->assertEquals(4.0, $product->fresh()->rating_avg);

        $this->get(route('product', $product))->assertSee('Lovely fabric and neat stitching.')->assertSee('Sana A.');
    }

    public function test_review_from_a_buyer_is_verified_and_one_per_number(): void
    {
        $variant = $this->variant();
        $order = app(PlaceOrder::class)->create(
            [['product_id' => $variant->product_id, 'variant_id' => $variant->id, 'quantity' => 1]],
            self::CUSTOMER,
            PaymentMethod::CashOnDelivery,
        );
        $order->update(['status' => OrderStatus::Delivered]);

        $form = fn () => Livewire::test(ProductReviews::class, ['product' => $variant->product])
            ->set('rating', 5)
            ->set('name', 'Ayesha Khan')
            ->set('phone', '03001234567')
            ->set('body', 'Exactly like the picture, thank you!');

        $form()->call('submit')->assertHasNoErrors();
        $this->assertTrue(Review::firstOrFail()->is_verified);

        $form()->call('submit')->assertHasErrors('body');
        $this->assertSame(1, Review::count());
    }

    public function test_reviews_screen_approves(): void
    {
        $this->admin('manager');
        $review = Review::create(['product_id' => $this->variant()->product_id, 'name' => 'Ali', 'rating' => 5, 'body' => 'Great quality!']);

        Livewire::test(ListReviews::class)
            ->assertCanSeeTableRecords([$review])
            ->callTableAction('approve', $review);

        $this->assertTrue($review->fresh()->is_approved);
    }

    // ---------- Info pages ----------

    public function test_info_pages_fill_in_store_details_and_show_in_footer(): void
    {
        $this->seed(PagesSeeder::class);
        config(['store.shipping.delivery_days' => '2–4 working days']);

        $this->get('/pages/delivery')
            ->assertOk()
            ->assertSee('2–4 working days')
            ->assertDontSee('{delivery_days}');

        $this->get('/')->assertSee(route('page', 'returns'));

        Page::where('slug', 'terms')->update(['is_active' => false]);
        $this->get('/pages/terms')->assertNotFound();
    }

    public function test_page_text_is_cleaned(): void
    {
        $page = Page::create(['title' => 'Test', 'content' => '<p>Hello</p><script>alert(1)</script>']);

        $this->get(route('page', $page))->assertSee('Hello')->assertDontSee('alert(1)', escape: false);
    }

    // ---------- Admin screens ----------

    public function test_new_admin_screens_load(): void
    {
        $this->admin();
        $banner = Banner::create(['title' => 'Slide', 'image' => 'banners/a.jpg']);
        $coupon = Coupon::create(['code' => 'TEST', 'type' => CouponType::Percent, 'value' => 5]);
        $page = Page::create(['title' => 'About us']);
        $review = Review::create(['product_id' => $this->variant()->product_id, 'name' => 'Ali', 'rating' => 5]);

        foreach ([
            '/admin/settings',
            '/admin/banners', '/admin/banners/create', "/admin/banners/{$banner->id}/edit",
            '/admin/coupons', '/admin/coupons/create', "/admin/coupons/{$coupon->id}/edit",
            '/admin/pages', '/admin/pages/create', "/admin/pages/{$page->slug}/edit",
            '/admin/reviews', "/admin/reviews/{$review->id}/edit",
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
