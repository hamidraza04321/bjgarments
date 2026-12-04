<?php

use App\Http\Controllers\Store\HomeController;
use App\Http\Controllers\Store\OrderPlacedController;
use App\Http\Controllers\Store\PageController;
use App\Http\Controllers\Store\ProductController;
use App\Livewire\Store\CartPage;
use App\Livewire\Store\Checkout;
use App\Livewire\Store\ProductBrowser;
use App\Livewire\Store\TrackOrder;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Customer website
|--------------------------------------------------------------------------
*/

Route::get('/', HomeController::class)->name('home');

Route::livewire('/shop', ProductBrowser::class)->name('shop');
Route::livewire('/category/{category:slug}', ProductBrowser::class)->name('category');
Route::livewire('/collection/{collection:slug}', ProductBrowser::class)->name('collection');

Route::get('/product/{product:slug}', ProductController::class)->name('product');

Route::livewire('/cart', CartPage::class)->name('cart');
Route::livewire('/checkout', Checkout::class)->name('checkout');
Route::get('/order/{order:order_number}', OrderPlacedController::class)->name('order.placed');
Route::livewire('/track-order', TrackOrder::class)->name('track-order');
Route::get('/pages/{page:slug}', PageController::class)->name('page');
