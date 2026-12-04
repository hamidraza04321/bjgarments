<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('money')) {
    /** Formats an amount in the store currency, e.g. "Rs 2,450". */
    function money(float|int|string|null $amount): string
    {
        return config('store.currency', 'Rs').' '.number_format((float) $amount);
    }
}

if (! function_exists('store_image')) {
    /** Public URL for an uploaded picture, or the neutral placeholder. */
    function store_image(?string $path): string
    {
        if (blank($path)) {
            return asset('images/placeholder.svg');
        }

        if (str_starts_with($path, 'http') || str_starts_with($path, 'data:')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}

if (! function_exists('whatsapp_link')) {
    /** wa.me link to the shop's WhatsApp, or null when no number is set. */
    function whatsapp_link(string $message = ''): ?string
    {
        $number = preg_replace('/\D+/', '', (string) config('store.contact.whatsapp'));

        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.$number.($message !== '' ? '?text='.rawurlencode($message) : '');
    }
}

if (! function_exists('store_favicon')) {
    /** The uploaded browser icon, or the default one. */
    function store_favicon(): string
    {
        $icon = config('store.favicon');

        return $icon ? store_image($icon) : asset('favicon.svg');
    }
}
