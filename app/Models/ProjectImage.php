<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class ProjectImage extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'original_path',
        'thumbnail_path',
        'medium_path',
        'large_path',
        'high_resolution_path',
        'alt_text',
        'sort_order',
        'is_featured',
    ];

    protected $casts = [
        'is_featured' => 'boolean',
        'sort_order' => 'integer',
    ];

    protected $appends = [
        'thumbnail_url',
        'medium_url',
        'large_url',
        'high_resolution_url',
        'srcset',
    ];

    /**
     * Storage disk instance.
     */
    protected function getStorageDisk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        $diskName = (function_exists('config') && app()->bound('config'))
            ? config('project_images.disk', 'public')
            : 'public';

        return Storage::disk($diskName);
    }

    /**
     * Parent project relation.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * URL for the thumbnail variant (<= 400px).
     */
    public function getThumbnailUrlAttribute(): string
    {
        if (function_exists('app') && app()->bound('filesystem')) {
            return $this->getStorageDisk()->url($this->thumbnail_path);
        }
        return '/storage/' . ltrim($this->thumbnail_path, '/');
    }

    /**
     * URL for the medium variant (<= 800px).
     */
    public function getMediumUrlAttribute(): string
    {
        if (function_exists('app') && app()->bound('filesystem')) {
            return $this->getStorageDisk()->url($this->medium_path);
        }
        return '/storage/' . ltrim($this->medium_path, '/');
    }

    /**
     * URL for the large variant (<= 1440px).
     */
    public function getLargeUrlAttribute(): string
    {
        if (function_exists('app') && app()->bound('filesystem')) {
            return $this->getStorageDisk()->url($this->large_path);
        }
        return '/storage/' . ltrim($this->large_path, '/');
    }

    /**
     * URL for the high resolution variant (<= 1920px).
     */
    public function getHighResolutionUrlAttribute(): string
    {
        if (function_exists('app') && app()->bound('filesystem')) {
            return $this->getStorageDisk()->url($this->high_resolution_path);
        }
        return '/storage/' . ltrim($this->high_resolution_path, '/');
    }

    /**
     * URL for the original uploaded image.
     */
    public function getOriginalUrlAttribute(): string
    {
        if (function_exists('app') && app()->bound('filesystem')) {
            return $this->getStorageDisk()->url($this->original_path);
        }
        return '/storage/' . ltrim($this->original_path, '/');
    }

    /**
     * HTML srcset string for responsive delivery.
     */
    public function getSrcsetAttribute(): string
    {
        return "{$this->thumbnail_url} 400w, {$this->medium_url} 800w, {$this->large_url} 1440w, {$this->high_resolution_url} 1920w";
    }

    /**
     * Delete all physical files from disk.
     */
    public function deleteFiles(): void
    {
        $disk = $this->getStorageDisk();
        $files = [
            $this->original_path,
            $this->thumbnail_path,
            $this->medium_path,
            $this->large_path,
            $this->high_resolution_path,
        ];

        foreach ($files as $file) {
            if ($file && $disk->exists($file)) {
                $disk->delete($file);
            }
        }
    }

    /**
     * Bootstrap model events to ensure clean physical deletion.
     */
    protected static function booted(): void
    {
        static::deleting(function (ProjectImage $image) {
            $image->deleteFiles();
        });
    }
}
