<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Fills `slug` from `name` when it is left empty, and keeps it unique.
 */
trait HasSlug
{
    protected static function bootHasSlug(): void
    {
        static::saving(function ($model): void {
            if (blank($model->slug)) {
                $model->slug = $model->name;
            }

            $model->slug = static::uniqueSlug(Str::slug($model->slug), $model->getKey());
        });
    }

    public static function uniqueSlug(string $base, int|string|null $ignoreId = null): string
    {
        $base = $base !== '' ? $base : Str::lower(Str::random(6));
        $slug = $base;
        $i = 2;

        while (
            static::query()
                ->when(method_exists(static::class, 'bootSoftDeletes'), fn ($q) => $q->withTrashed())
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
