<?php

namespace App\Models;

use App\Services\IconCatalogue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ManagedIcon extends Model
{
    use HasFactory;

    public const SOURCE_LIBRARY = 'library';
    public const SOURCE_CUSTOM_SVG = 'custom_svg';

    public const CATEGORIES = [
        'social' => 'Social Media',
        'communication' => 'Communication',
        'navigation' => 'Navigation',
        'business' => 'Business',
        'technology' => 'Technology',
        'location' => 'Location',
        'general' => 'General',
        'custom' => 'Custom',
    ];

    public const SOURCE_TYPES = [
        self::SOURCE_LIBRARY => 'Built-in Library',
        self::SOURCE_CUSTOM_SVG => 'Custom SVG',
    ];

    protected $fillable = [
        'name',
        'slug',
        'source_type',
        'library_name',
        'icon_identifier',
        'svg_content',
        'file_path',
        'category',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $appends = [
        'storage_url',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected static function boot()
    {
        parent::boot();

        static::saving(function (ManagedIcon $icon) {
            if (empty($icon->slug)) {
                $baseSlug = Str::slug($icon->name);
                $slug = $baseSlug;
                $counter = 1;

                while (static::where('slug', $slug)->where('id', '!=', $icon->id ?? 0)->exists()) {
                    $slug = $baseSlug . '-' . (++$counter);
                }

                $icon->slug = $slug;
            }

            $icon->category = strtolower(trim($icon->category ?? 'general'));
            $icon->source_type = strtolower(trim($icon->source_type ?? self::SOURCE_LIBRARY));
        });
    }

    /**
     * Managed links that reference this icon via foreign key.
     */
    public function links(): HasMany
    {
        return $this->hasMany(ManagedLink::class, 'icon_id');
    }

    /**
     * Scope for active icons.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope for category filter.
     */
    public function scopeCategory(Builder $query, string|array $category): Builder
    {
        if (is_array($category)) {
            return $query->whereIn('category', array_map('strtolower', $category));
        }

        return $query->where('category', strtolower($category));
    }

    /**
     * Scope for source type filter.
     */
    public function scopeSource(Builder $query, string $sourceType): Builder
    {
        return $query->where('source_type', strtolower($sourceType));
    }

    /**
     * Scope for display order.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order', 'asc')->orderBy('id', 'asc');
    }

    /**
     * Scope for keyword search across name, slug, description, and identifier.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        $term = trim($term);

        return $query->where(function (Builder $q) use ($term) {
            $q->where('name', 'like', "%{$term}%")
              ->orWhere('slug', 'like', "%{$term}%")
              ->orWhere('icon_identifier', 'like', "%{$term}%")
              ->orWhere('description', 'like', "%{$term}%")
              ->orWhere('category', 'like', "%{$term}%");
        });
    }

    /**
     * Determine if icon originates from built-in library.
     */
    public function isLibrary(): bool
    {
        return $this->source_type === self::SOURCE_LIBRARY;
    }

    /**
     * Determine if icon is a custom uploaded SVG.
     */
    public function isCustomSvg(): bool
    {
        return $this->source_type === self::SOURCE_CUSTOM_SVG;
    }

    /**
     * Check if this icon is in active use by any link records.
     */
    public function isInUse(): bool
    {
        if ($this->links()->exists()) {
            return true;
        }

        return ManagedLink::query()
            ->where('icon', $this->slug)
            ->orWhere('icon', $this->icon_identifier)
            ->exists();
    }

    /**
     * Return count of links currently referencing this icon.
     */
    public function usageCount(): int
    {
        $byFk = $this->links()->count();
        $byString = ManagedLink::query()
            ->where(function ($q) {
                $q->where('icon', $this->slug);
                if ($this->icon_identifier) {
                    $q->orWhere('icon', $this->icon_identifier);
                }
            })
            ->whereNull('icon_id')
            ->count();

        return $byFk + $byString;
    }

    /**
     * Get inner SVG path markup for rendering.
     */
    public function getRenderableInnerSvgAttribute(): string
    {
        if ($this->isLibrary() && !empty($this->icon_identifier)) {
            $path = IconCatalogue::getSvgPath($this->icon_identifier);
            if ($path) {
                return $path;
            }
        }

        return $this->svg_content ?? '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2z"/>';
    }

    /**
     * Return formatted category human label.
     */
    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? Str::headline($this->category);
    }

    /**
     * Return formatted source type label.
     */
    public function getSourceLabelAttribute(): string
    {
        return self::SOURCE_TYPES[$this->source_type] ?? Str::headline($this->source_type);
    }

    /**
     * Return public storage URL for custom SVG vector graphic.
     */
    public function getStorageUrlAttribute(): ?string
    {
        if ($this->isCustomSvg() && !empty($this->file_path)) {
            if (function_exists('app') && app()->bound('filesystem')) {
                return Storage::disk('public')->url($this->file_path);
            }
            return '/storage/' . ltrim($this->file_path, '/');
        }

        return null;
    }
}
