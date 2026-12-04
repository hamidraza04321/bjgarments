<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** A slide in the home page banner. */
class Banner extends Model
{
    protected $fillable = [
        'title', 'eyebrow', 'subtitle', 'button_text', 'link', 'image', 'mobile_image',
        'text_position', 'dark_text', 'is_active', 'starts_at', 'ends_at', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'dark_text' => 'boolean',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /** Switched on and inside its start / end dates. */
    public function scopeLive(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function isLive(): bool
    {
        return $this->is_active
            && (! $this->starts_at || $this->starts_at->isPast())
            && (! $this->ends_at || $this->ends_at->isFuture());
    }

    /** Relative links ("/shop") become full URLs. */
    public function url(): ?string
    {
        if (blank($this->link)) {
            return null;
        }

        return str_starts_with($this->link, 'http') ? $this->link : url($this->link);
    }
}
