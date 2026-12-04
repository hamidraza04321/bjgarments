<?php

namespace App\Providers;

use App\Support\Cart\Cart;
use App\Support\Settings;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // One cart per request, so its lines are only loaded once.
        $this->app->scoped(Cart::class, fn ($app) => new Cart($app['session.store']));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Shop details saved in the admin override the defaults in config/store.php.
        Settings::apply();
    }
}
