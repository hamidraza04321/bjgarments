<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Icons\Heroicon;

/** Where an order came from. */
enum OrderSource: string implements HasColor, HasIcon, HasLabel
{
    case Website = 'website';
    case WhatsApp = 'whatsapp';
    case Phone = 'phone';
    case Social = 'social';
    case WalkIn = 'walk_in';

    public function getLabel(): string
    {
        return match ($this) {
            self::Website => 'Website',
            self::WhatsApp => 'WhatsApp',
            self::Phone => 'Phone call',
            self::Social => 'Facebook / Instagram',
            self::WalkIn => 'Walk-in',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Website => 'primary',
            self::WhatsApp => 'success',
            default => 'gray',
        };
    }

    public function getIcon(): Heroicon
    {
        return match ($this) {
            self::Website => Heroicon::OutlinedGlobeAlt,
            self::WhatsApp => Heroicon::OutlinedChatBubbleLeftRight,
            self::Phone => Heroicon::OutlinedPhone,
            self::Social => Heroicon::OutlinedHeart,
            self::WalkIn => Heroicon::OutlinedBuildingStorefront,
        };
    }

    /** Sources staff can pick when entering an order by hand. */
    public static function manual(): array
    {
        return [self::WhatsApp, self::Phone, self::Social, self::WalkIn];
    }
}
