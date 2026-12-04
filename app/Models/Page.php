<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * An information page such as "About us" or "Return policy".
 *
 * The text may use {store}, {phone}, {whatsapp}, {email}, {address},
 * {delivery_days}, {delivery_charge} and {free_delivery}; they are filled
 * from Store settings, so pages stay right when those details change.
 */
class Page extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'slug', 'content', 'meta_description', 'is_active', 'show_in_footer', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'show_in_footer' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            $page->slug = Str::slug($page->slug ?: $page->title);
        });
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** @return array<string, string> placeholder => value */
    public static function placeholders(): array
    {
        $freeOver = (int) config('store.shipping.free_over');

        return [
            '{store}' => (string) config('app.name'),
            '{phone}' => (string) config('store.contact.phone'),
            '{whatsapp}' => '+'.preg_replace('/\D+/', '', (string) config('store.contact.whatsapp')),
            '{email}' => (string) config('store.contact.email'),
            '{address}' => (string) config('store.contact.address'),
            '{delivery_days}' => (string) config('store.shipping.delivery_days'),
            '{delivery_charge}' => money(config('store.shipping.flat_rate')),
            '{free_delivery}' => $freeOver > 0 ? money($freeOver) : 'not offered',
        ];
    }

    /** Safe HTML for the website with the placeholders filled in. */
    public function html(): string
    {
        $placeholders = array_map('e', self::placeholders());

        return strtr(str((string) $this->content)->sanitizeHtml()->toString(), $placeholders);
    }

    /** Pages linked in the website footer. */
    public static function footer(): \Illuminate\Support\Collection
    {
        return self::query()->active()->where('show_in_footer', true)->orderBy('sort_order')->get(['id', 'title', 'slug']);
    }
}
