<?php

namespace App\Livewire\Store;

use App\Models\Category;
use App\Models\Collection;
use App\Models\Color;
use App\Models\ProductVariant;
use App\Models\Size;
use App\Support\Storefront;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * The shop: all products, one category, one collection or search results,
 * with filters kept in the address bar so links can be shared.
 */
class ProductBrowser extends Component
{
    use WithPagination;

    public const SORTS = [
        'featured' => 'Featured',
        'newest' => 'Newest',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    #[Locked]
    public ?int $categoryId = null;

    #[Locked]
    public ?int $collectionId = null;

    #[Url(except: '')]
    public string $q = '';

    #[Url(except: [])]
    public array $sizes = [];

    #[Url(except: [])]
    public array $colors = [];

    #[Url(except: '')]
    public string $min = '';

    #[Url(except: '')]
    public string $max = '';

    #[Url(except: false, as: 'in_stock')]
    public bool $inStock = false;

    #[Url(except: 'featured')]
    public string $sort = 'featured';

    public function mount(?Category $category = null, ?Collection $collection = null): void
    {
        if ($category?->exists) {
            abort_unless($category->is_active && (! $category->parent || $category->parent->is_active), 404);
            $this->categoryId = $category->id;
        }

        if ($collection?->exists) {
            abort_unless($collection->is_active, 404);
            $this->collectionId = $collection->id;
        }

        if (! array_key_exists($this->sort, self::SORTS)) {
            $this->sort = 'featured';
        }
    }

    public function updated(string $property): void
    {
        if (in_array(Str::before($property, '.'), ['q', 'sizes', 'colors', 'min', 'max', 'inStock', 'sort'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset('sizes', 'colors', 'min', 'max', 'inStock');
        $this->resetPage();
    }

    public function removeSize(int $id): void
    {
        $this->sizes = array_values(array_diff($this->sizes, [$id]));
        $this->resetPage();
    }

    public function removeColor(int $id): void
    {
        $this->colors = array_values(array_diff($this->colors, [$id]));
        $this->resetPage();
    }

    public function activeFilterCount(): int
    {
        return count($this->sizes) + count($this->colors) + ($this->min !== '' || $this->max !== '' ? 1 : 0) + ($this->inStock ? 1 : 0);
    }

    /** Products in this page's scope before filters (category, collection, search). */
    protected function scoped(): Builder
    {
        return Storefront::products()
            ->when($this->categoryId, function (Builder $query) {
                $query->whereIn('category_id', Storefront::categoryIds(Category::findOrFail($this->categoryId)));
            })
            ->when($this->collectionId, function (Builder $query) {
                $query->whereHas('collections', fn (Builder $query) => $query->whereKey($this->collectionId));
            })
            ->when(trim($this->q) !== '', function (Builder $query) {
                $term = '%'.str_replace(['%', '_'], ['\%', '\_'], trim($this->q)).'%';
                $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', $term)
                    ->orWhere('sku', 'like', $term)
                    ->orWhere('short_description', 'like', $term)
                    ->orWhereHas('category', fn (Builder $query) => $query->where('name', 'like', $term)));
            });
    }

    protected function filtered(): Builder
    {
        $sizes = array_map('intval', $this->sizes);
        $colors = array_map('intval', $this->colors);

        return $this->scoped()
            ->when($sizes || $colors, function (Builder $query) use ($sizes, $colors) {
                $query->whereHas('variants', fn (Builder $query) => $query
                    ->where('is_active', true)
                    ->when($sizes, fn (Builder $query) => $query->whereIn('size_id', $sizes))
                    ->when($colors, fn (Builder $query) => $query->whereIn('color_id', $colors))
                    ->when($this->inStock, fn (Builder $query) => $query->where('stock', '>', 0)));
            })
            ->when(is_numeric($this->min), fn (Builder $query) => $query->where('price', '>=', (float) $this->min))
            ->when(is_numeric($this->max), fn (Builder $query) => $query->where('price', '<=', (float) $this->max))
            ->when($this->inStock, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('track_stock', false)
                ->orWhere('stock', '>', 0)))
            ->tap(fn (Builder $query) => match ($this->sort) {
                'newest' => $query->latest(),
                'price_asc' => $query->orderBy('price'),
                'price_desc' => $query->orderByDesc('price'),
                default => $query->orderByDesc('is_featured')->orderByDesc('is_new_arrival')->latest(),
            })
            ->orderByDesc('id');
    }

    public function render(): View
    {
        $category = $this->categoryId ? Category::with(['parent', 'children' => fn ($query) => $query->active()])->find($this->categoryId) : null;
        $collection = $this->collectionId ? Collection::find($this->collectionId) : null;

        $scopeIds = $this->scoped()->reorder()->select('products.id');
        $variantsInScope = ProductVariant::query()->where('is_active', true)->whereIn('product_id', $scopeIds);

        $sizeOptions = Size::query()->whereIn('id', (clone $variantsInScope)->select('size_id'))->orderBy('sort_order')->get();
        $colorOptions = Color::query()->whereIn('id', (clone $variantsInScope)->select('color_id'))->orderBy('sort_order')->get();
        $priceRange = $this->scoped()->reorder()->toBase()->selectRaw('min(price) as low, max(price) as high')->first();

        // Sub-categories to jump between.
        $subNav = collect();
        if ($category) {
            $parent = $category->parent ?? $category;
            $subNav = $parent->children()->active()->get();
        }

        if (trim($this->q) !== '') {
            $title = 'Search: '.trim($this->q);
            $heading = 'Results for “'.trim($this->q).'”';
        } else {
            $title = $category?->meta_title ?: ($category?->name ?? $collection?->meta_title ?: ($collection?->name ?? 'Shop all'));
            $heading = $category?->name ?? $collection?->name ?? 'Shop all';
        }

        return view('livewire.store.product-browser', [
            'products' => $this->filtered()->paginate(12),
            'category' => $category,
            'collection' => $collection,
            'subNav' => $subNav,
            'sizeOptions' => $sizeOptions,
            'colorOptions' => $colorOptions,
            'priceRange' => $priceRange,
            'heading' => $heading,
            'sorts' => self::SORTS,
        ])->layoutData([
            'title' => $title,
            'description' => $category?->meta_description ?: ($category?->description ?: ($collection?->meta_description ?: $collection?->description)),
            'image' => $collection?->banner ? store_image($collection->banner) : ($category?->image ? store_image($category->image) : null),
        ]);
    }
}
