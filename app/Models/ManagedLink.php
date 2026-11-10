<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ManagedLink extends Model
{
    use HasFactory;

    /**
     * Predefined standard categories. Additional custom categories are allowed dynamically.
     */
    public const CATEGORIES = [
        'social' => 'Social Media',
        'website' => 'Website',
        'internal' => 'Internal Navigation',
        'contact' => 'Contact & Support',
        'external' => 'External Resources',
        'portfolio' => 'Portfolio',
        'partnerships' => 'Partnerships & Network',
        'custom' => 'Custom',
    ];

    protected $fillable = [
        'name',
        'slug',
        'url',
        'category',
        'description',
        'icon',
        'icon_id',
        'display_label',
        'open_in_new_tab',
        'is_active',
        'sort_order',
    ];

    /**
     * Associated managed icon record.
     */
    public function iconRelation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(ManagedIcon::class, 'icon_id');
    }

    protected $casts = [
        'open_in_new_tab' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    /**
     * Automatically generate unique slug if not provided.
     */
    protected static function boot()
    {
        parent::boot();

        static::saving(function (ManagedLink $link) {
            if (empty($link->slug)) {
                $baseSlug = Str::slug($link->name);
                $slug = $baseSlug;
                $counter = 1;

                while (static::where('slug', $slug)->where('id', '!=', $link->id ?? 0)->exists()) {
                    $slug = $baseSlug . '-' . (++$counter);
                }

                $link->slug = $slug;
            }

            // Standardize category slug (lowercase, trimmed)
            $link->category = strtolower(trim($link->category ?? 'custom'));
        });
    }

    /**
     * Scope for active links.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope by category or array of categories.
     */
    public function scopeCategory(Builder $query, string|array $category): Builder
    {
        if (is_array($category)) {
            return $query->whereIn('category', array_map('strtolower', $category));
        }

        return $query->where('category', strtolower($category));
    }

    /**
     * Scope for display order.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Scope for keyword search across name, url, label and description.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('display_label', 'like', "%{$term}%")
              ->orWhere('url', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%")
              ->orWhere('category', 'like', "%{$term}%");
        });
    }

    /**
     * Determine if URL points to an external destination.
     */
    public function isExternal(): bool
    {
        return Str::startsWith($this->url, ['http://', 'https://', '//']);
    }

    /**
     * Determine if URL is a mailto: link.
     */
    public function isMailto(): bool
    {
        return Str::startsWith(strtolower($this->url), 'mailto:');
    }

    /**
     * Determine if URL is a telephone link.
     */
    public function isTel(): bool
    {
        return Str::startsWith(strtolower($this->url), 'tel:');
    }

    /**
     * Determine if URL is an internal application route.
     */
    public function isInternal(): bool
    {
        return Str::startsWith($this->url, '/') && !Str::startsWith($this->url, '//');
    }

    /**
     * Return safe, sanitized URL preventing dangerous protocols (javascript:, data:, vbscript:).
     */
    public function getSafeUrlAttribute(): string
    {
        $url = trim($this->url);
        $lower = strtolower($url);

        // Disallow dangerous schemes
        if (Str::startsWith($lower, ['javascript:', 'data:', 'vbscript:', 'file:'])) {
            return '#unsafe-link-blocked';
        }

        return $url;
    }

    /**
     * Get computed label for display.
     */
    public function getLabelAttribute(): string
    {
        return !empty($this->display_label) ? $this->display_label : $this->name;
    }

    /**
     * Return rel attribute value for security.
     */
    public function getRelAttribute(): ?string
    {
        if ($this->open_in_new_tab || $this->isExternal()) {
            return 'noopener noreferrer';
        }

        return null;
    }

    /**
     * Return target attribute value.
     */
    public function getTargetAttribute(): string
    {
        return $this->open_in_new_tab ? '_blank' : '_self';
    }

    /**
     * Return formatted category human label.
     */
    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? Str::headline($this->category);
    }
}
