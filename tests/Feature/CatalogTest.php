<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Models\Category;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\User;
use App\Support\StoreMetrics;
use Filament\Actions\Testing\TestAction;
use Database\Seeders\CatalogDefaultsSeeder;
use Database\Seeders\RolesAndAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.admin.email' => null]);
        $this->seed([CatalogDefaultsSeeder::class, RolesAndAdminSeeder::class]);
    }

    private function actingAsRole(string $role): User
    {
        $user = User::factory()->create()->assignRole($role);
        $this->actingAs($user);

        return $user;
    }

    // ---------- Model rules ----------

    public function test_slugs_are_made_from_the_name_and_kept_unique(): void
    {
        $a = Product::factory()->create(['name' => 'Lawn Kurta']);
        $b = Product::factory()->create(['name' => 'Lawn Kurta']);

        $this->assertSame('lawn-kurta', $a->slug);
        $this->assertSame('lawn-kurta-2', $b->slug);
    }

    public function test_slug_stays_unique_against_deleted_products(): void
    {
        Product::factory()->create(['name' => 'Silk Shawl'])->delete();

        $this->assertSame('silk-shawl-2', Product::factory()->create(['name' => 'Silk Shawl'])->slug);
    }

    public function test_product_stock_is_the_total_of_its_active_variants(): void
    {
        $product = Product::factory()->create(['has_variants' => true, 'stock' => 0]);
        [$s, $m] = Size::orderBy('sort_order')->take(2)->get();

        $product->variants()->create(['size_id' => $s->id, 'stock' => 4]);
        $variant = $product->variants()->create(['size_id' => $m->id, 'stock' => 6]);
        $this->assertSame(10, $product->fresh()->stock);

        $variant->update(['is_active' => false]);
        $this->assertSame(4, $product->fresh()->stock);

        $product->variants()->first()->delete();
        $this->assertSame(0, $product->fresh()->stock);
    }

    public function test_turning_off_variants_removes_them(): void
    {
        $product = Product::factory()->create(['has_variants' => true]);
        $product->variants()->create(['size_id' => Size::first()->id, 'stock' => 3]);

        $product->update(['has_variants' => false, 'stock' => 9]);

        $this->assertSame(0, $product->variants()->count());
        $this->assertSame(9, $product->fresh()->stock);
    }

    public function test_discount_profit_and_stock_status(): void
    {
        $product = Product::factory()->make([
            'price' => 2400, 'compare_at_price' => 3000, 'cost_price' => 1500,
            'stock' => 3, 'low_stock_threshold' => 5,
        ]);

        $this->assertSame(20, $product->discountPercent());
        $this->assertSame(900.0, $product->profit());
        $this->assertSame(Product::STOCK_LOW, $product->stockStatus());

        $product->stock = 0;
        $this->assertSame(Product::STOCK_OUT, $product->stockStatus());

        $product->track_stock = false;
        $this->assertSame(Product::STOCK_IN, $product->stockStatus());
    }

    public function test_dashboard_counts_products_and_low_stock(): void
    {
        Product::factory()->create(['stock' => 50]);
        Product::factory()->create(['stock' => 2]);
        Product::factory()->create(['stock' => 0]);
        Product::factory()->create(['stock' => 0, 'track_stock' => false]);

        $metrics = app(StoreMetrics::class);

        $this->assertSame(4, $metrics->productsCount());
        $this->assertSame(2, $metrics->lowStockCount());
    }

    // ---------- Admin screens ----------

    public function test_super_admin_can_open_every_catalog_screen(): void
    {
        $this->actingAsRole(User::SUPER_ADMIN);
        $product = Product::factory()->create();

        foreach ([
            '/admin/products', '/admin/products/create', "/admin/products/{$product->id}/edit",
            '/admin/categories', '/admin/categories/create',
            '/admin/collections', '/admin/collections/create',
            '/admin/sizes', '/admin/colors',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_creating_a_simple_product_from_the_admin(): void
    {
        $this->actingAsRole('manager');
        $category = Category::factory()->create();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Black Lawn Kurti',
                'category_id' => $category->id,
                'price' => 2500,
                'compare_at_price' => 3000,
                'cost_price' => 1400,
                'has_variants' => false,
                'stock' => 12,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::where('slug', 'black-lawn-kurti')->firstOrFail();
        $this->assertSame(12, $product->stock);
        $this->assertSame(17, $product->discountPercent());
    }

    public function test_old_price_must_be_higher_than_selling_price(): void
    {
        $this->actingAsRole('manager');

        Livewire::test(CreateProduct::class)
            ->fillForm(['name' => 'Test', 'price' => 3000, 'compare_at_price' => 2000, 'stock' => 1])
            ->call('create')
            ->assertHasFormErrors(['compare_at_price']);
    }

    public function test_product_with_variants_saves_rows_and_total_stock(): void
    {
        $this->actingAsRole('manager');
        $m = Size::where('name', 'M')->first();
        $l = Size::where('name', 'L')->first();
        $black = Color::where('name', 'Black')->first();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Cotton Kurta',
                'price' => 3200,
                'has_variants' => true,
                'variants' => [
                    ['size_id' => $m->id, 'color_id' => $black->id, 'stock' => 5, 'is_active' => true],
                    ['size_id' => $l->id, 'color_id' => $black->id, 'stock' => 7, 'is_active' => true],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $product = Product::where('slug', 'cotton-kurta')->firstOrFail();
        $this->assertSame(2, $product->variants()->count());
        $this->assertSame(12, $product->stock);
    }

    public function test_the_same_size_and_colour_cannot_be_listed_twice(): void
    {
        $this->actingAsRole('manager');
        $m = Size::where('name', 'M')->first();

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Twice',
                'price' => 1000,
                'has_variants' => true,
                'variants' => [
                    ['size_id' => $m->id, 'color_id' => null, 'stock' => 1, 'is_active' => true],
                    ['size_id' => $m->id, 'color_id' => null, 'stock' => 2, 'is_active' => true],
                ],
            ])
            ->call('create')
            ->assertHasFormErrors(['variants']);

        $this->assertFalse(Product::where('name', 'Twice')->exists());
    }

    public function test_create_variants_button_adds_missing_combinations(): void
    {
        $this->actingAsRole('manager');
        $product = Product::factory()->create(['has_variants' => true]);
        $s = Size::where('name', 'S')->first();
        $m = Size::where('name', 'M')->first();
        $black = Color::where('name', 'Black')->first();
        $product->variants()->create(['size_id' => $s->id, 'color_id' => $black->id, 'stock' => 2]);

        $component = Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
            ->fillForm(['pick_sizes' => [$s->id, $m->id], 'pick_colors' => [$black->id]])
            ->callAction(TestAction::make('createVariants')->schemaComponent('variantActions', schema: 'form'))
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(2, $product->variants()->count());
        $this->assertTrue($product->variants()->where('size_id', $m->id)->exists());
    }

    // ---------- Permissions ----------

    public function test_order_staff_can_view_but_not_change_products(): void
    {
        $this->actingAsRole('order_staff');
        $product = Product::factory()->create();

        $this->get('/admin/products')->assertOk();
        $this->get('/admin/products/create')->assertForbidden();
        $this->get("/admin/products/{$product->id}/edit")->assertForbidden();
        $this->get('/admin/categories')->assertForbidden();
    }

    public function test_manager_cannot_permanently_delete_products(): void
    {
        $manager = $this->actingAsRole('manager');
        $product = Product::factory()->create();

        $this->assertTrue($manager->can('update', $product));
        $this->assertTrue($manager->can('delete', $product));
        $this->assertFalse($manager->can('forceDelete', $product));
    }
}
