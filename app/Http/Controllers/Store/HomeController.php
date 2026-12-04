<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Category;
use App\Models\Collection;
use App\Models\Product;
use App\Support\Storefront;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        // Admin banners take the top spot; without them the featured collection is the hero.
        $banners = Banner::query()->live()->orderBy('sort_order')->get();

        $hero = Collection::query()
            ->active()
            ->where('is_featured', true)
            ->orderBy('sort_order')
            ->first();

        $heroProducts = $hero
            ? $hero->products()->active()->orderByPivot('sort_order')->take(3)->get()
            : collect();

        if ($heroProducts->count() < 3) {
            $heroProducts = $heroProducts->merge(
                Storefront::products()->whereNotIn('id', $heroProducts->pluck('id'))
                    ->orderByDesc('is_featured')->latest()->take(3 - $heroProducts->count())->get()
            );
        }

        $categories = Storefront::menu()->map(function (Category $category) {
            $ids = Storefront::categoryIds($category);
            $category->setAttribute('products_total', Product::active()->whereIn('category_id', $ids)->count());
            $category->setAttribute('cover', $category->image
                ?: Product::active()->whereIn('category_id', $ids)->whereNotNull('images')->latest()->value('images')[0] ?? null);

            return $category;
        });

        $newArrivals = Storefront::products()->where('is_new_arrival', true)->latest()->take(8)->get();

        if ($newArrivals->isEmpty()) {
            $newArrivals = Storefront::products()->latest()->take(8)->get();
        }

        // Favourites not already shown above; topped up with other styles
        // so the section never looks half empty.
        $featured = Storefront::products()
            ->where('is_featured', true)
            ->whereNotIn('id', $newArrivals->take(8)->pluck('id'))
            ->latest()
            ->take(8)
            ->get();
        $featuredTitle = 'Most loved';

        if ($featured->count() < 4) {
            $featured = $featured->merge(Storefront::products()
                ->whereNotIn('id', $newArrivals->take(8)->pluck('id')->merge($featured->pluck('id')))
                ->latest()
                ->take(4 - $featured->count())
                ->get());
            $featuredTitle = 'More to explore';
        }

        $collections = Collection::query()
            ->active()
            ->with(['products' => fn ($query) => $query->active()->orderByPivot('sort_order')->take(3)])
            ->withCount(['products' => fn ($query) => $query->active()])
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (Collection $collection) => $collection->products_count > 0)
            ->take(2);

        // Full rows only (4 per row on desktop), so no product sits alone.
        $fullRows = fn ($items) => $items->take($items->count() >= 8 ? 8 : min(4, $items->count()));
        $newArrivals = $fullRows($newArrivals);
        $featured = $fullRows($featured);

        return view('store.home', compact('banners', 'hero', 'heroProducts', 'categories', 'newArrivals', 'featured', 'featuredTitle', 'collections'));
    }
}
