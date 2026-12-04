<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Shop settings edited in the admin (Settings → Store settings).
 *
 * Defaults live in config/store.php. Saved values are stored by config key
 * and laid over the config on every request, so the rest of the code just
 * reads config('store...') and never needs to know where a value came from.
 */
class Settings
{
    public const CACHE_KEY = 'store.settings';

    /** Config keys the admin may change. */
    public const KEYS = [
        'app.name',
        'store.tagline',
        'store.logo',
        'store.logo_light',
        'store.logo_subtitle',
        'store.favicon',
        'store.brand_color',
        'store.announcement',
        'store.contact.phone',
        'store.contact.whatsapp',
        'store.contact.email',
        'store.contact.address',
        'store.contact.hours',
        'store.social.facebook',
        'store.social.instagram',
        'store.social.tiktok',
        'store.shipping.flat_rate',
        'store.shipping.free_over',
        'store.shipping.delivery_days',
        'store.couriers',
        'store.order_prefix',
        'store.cart.max_quantity',
        'store.checkout.max_orders_per_hour',
        'store.reviews.enabled',
        'store.reviews.auto_approve',
        'store.whatsapp_messages.confirm',
        'store.whatsapp_messages.shipped',
        'store.whatsapp_messages.general',
    ];

    /** @return array<string, mixed> saved values by config key */
    public static function saved(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => Setting::query()
            ->whereIn('key', self::KEYS)
            ->pluck('value', 'key')
            ->all());
    }

    /** Lays the saved values over the config. Quietly does nothing before the first migration. */
    public static function apply(): void
    {
        try {
            config(self::saved());
        } catch (Throwable) {
            // No database or settings table yet (fresh install).
        }
    }

    /** @param  array<string, mixed>  $values  by config key; unknown keys are ignored */
    public static function save(array $values): void
    {
        foreach (array_intersect_key($values, array_flip(self::KEYS)) as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
        self::apply();
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::saved());
    }
}
