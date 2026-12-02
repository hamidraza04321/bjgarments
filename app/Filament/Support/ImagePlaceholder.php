<?php

namespace App\Filament\Support;

/**
 * Inline SVG shown when a record has no picture yet (no external service).
 */
class ImagePlaceholder
{
    public static function for(?string $text): string
    {
        $letter = htmlspecialchars(mb_strtoupper(mb_substr(trim((string) $text), 0, 1)) ?: '?', ENT_QUOTES);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 88 88">'
            .'<rect width="88" height="88" rx="14" fill="#f1f5f9"/>'
            .'<text x="44" y="56" text-anchor="middle" font-family="Poppins,Arial,sans-serif" font-size="34" font-weight="600" fill="#94a3b8">'.$letter.'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
