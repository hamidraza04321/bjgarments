<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Storefront;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __invoke(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['category.parent', 'variants.size', 'variants.color']);

        $related = Storefront::products()
            ->whereKeyNot($product->id)
            ->when($product->category_id, fn ($query) => $query->orderByRaw('category_id = ? desc', [$product->category_id]))
            ->orderByDesc('is_featured')
            ->latest()
            ->take(4)
            ->get();

        return view('store.product', compact('product', 'related'));
    }
}
