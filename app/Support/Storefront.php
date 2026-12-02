<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Shared queries for the customer website.
 */
class Storefront
{
    /** Top-level menu categories with their visible sub-categories. */
    public static function menu(): Collection
    {
        return once(fn () => Category::query()
            ->active()
            ->where('show_in_menu', true)
            ->whereNull('parent_id')
            ->with(['children' => fn ($query) => $query->active()->where('show_in_menu', true)])
            ->orderBy('sort_order')
            ->get());
    }

    /** Products a customer is allowed to see, with what cards need. */
    public static function products(): Builder
    {
        return Product::query()
            ->active()
            ->with('category:id,name,slug');
    }

    /** Ids of a category and all of its sub-categories. */
    public static function categoryIds(Category $category): array
    {
        return [$category->id, ...$category->children()->active()->pluck('id')->all()];
    }
}
