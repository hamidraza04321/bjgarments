<?php

/*
|--------------------------------------------------------------------------
| Store settings
|--------------------------------------------------------------------------
|
| Default shop details. Everything here that a shop owner would change can
| be edited in the admin (Settings → Store settings); saved values override
| these defaults (see App\Support\Settings).
|
*/

return [

    'tagline' => env('STORE_TAGLINE', 'Quality clothing for the whole family'),

    // Uploaded logo (dark, for light backgrounds) and an optional light version
    // for the footer. Empty: the store name's initials are shown instead.
    'logo' => null,
    'logo_light' => null,
    'logo_subtitle' => 'Clothing',
    'favicon' => null,

    // Main accent colour of the website (buttons, prices, links).
    'brand_color' => '#be123c',

    // Text for the thin bar at the top of the website. Empty: shows the free-delivery offer.
    'announcement' => null,

    'currency' => 'Rs',

    // Order numbers look like BJ-10001.
    'order_prefix' => env('STORE_ORDER_PREFIX', 'BJ'),

    'contact' => [
        'phone' => env('STORE_PHONE', '+92 300 0000000'),
        // International format without "+" or spaces, used for wa.me links.
        'whatsapp' => env('STORE_WHATSAPP', '923000000000'),
        'email' => env('STORE_EMAIL', 'orders@bjgarments.test'),
        'address' => env('STORE_ADDRESS', 'Lahore, Pakistan'),
        'hours' => env('STORE_HOURS', 'Mon – Sat, 10am – 8pm'),
    ],

    'social' => [
        'facebook' => env('STORE_FACEBOOK'),
        'instagram' => env('STORE_INSTAGRAM'),
        'tiktok' => env('STORE_TIKTOK'),
    ],

    'shipping' => [
        'flat_rate' => (int) env('STORE_SHIPPING_RATE', 250),
        // Orders at or above this subtotal ship free. 0 turns free shipping off.
        'free_over' => (int) env('STORE_FREE_SHIPPING_OVER', 5000),
        'delivery_days' => env('STORE_DELIVERY_DAYS', '3–5 working days'),
    ],

    // Suggested in the admin when an order is shipped (any name can be typed).
    'couriers' => ['TCS', 'Leopards', 'M&P', 'PostEx', 'Trax', 'Call Courier', 'BlueEx', 'Daewoo FastEx', 'Pakistan Post', 'Own rider'],

    // WhatsApp messages staff send from an order. Placeholders:
    // {name} {order} {total} {store} {courier} {tracking} {link}
    'whatsapp_messages' => [
        'confirm' => "Assalam-o-Alaikum {name}! Thank you for shopping with {store}.\nWe received your order {order} for {total} (Cash on Delivery).\nPlease reply YES to confirm it.",
        'shipped' => "Hi {name}, your order {order} is on its way with {courier}.\nTracking number: {tracking}\nPlease keep {total} ready for the rider. Track it here: {link}",
        'general' => "Hi {name}, this is {store} about your order {order}.",
    ],

    'cart' => [
        // Most pieces of one item a customer can order at once.
        'max_quantity' => 10,
    ],

    'reviews' => [
        'enabled' => true,
        // Off: new reviews wait for approval in the admin before they show.
        'auto_approve' => false,
    ],

    'checkout' => [
        // Orders allowed per phone number / IP within an hour (stops spam orders).
        'max_orders_per_hour' => 5,
    ],

];
