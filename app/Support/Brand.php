<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Store branding used across the admin panel.
 *
 * Reads from config for now; Phase 5 moves these into admin Settings
 * so the same code can be handed to another shop.
 */
class Brand
{
    public static function name(): string
    {
        return (string) config('app.name', 'Store');
    }

    /**
     * Short monogram for the logo mark, e.g. "BJ Garments" -> "BJ", "Moon Fabrics" -> "MF".
     */
    public static function initials(): string
    {
        $words = preg_split('/\s+/', trim(self::name())) ?: [];
        $first = $words[0] ?? 'S';

        if (mb_strlen($first) <= 3) {
            return Str::upper($first);
        }

        return Str::upper(collect($words)->take(2)->map(fn (string $w): string => mb_substr($w, 0, 1))->implode(''));
    }
}
