<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Project extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_id',
        'name',
        'slug',
        'industry',
        'summary',
        'problem_statement',
        'solution_delivered',
        'features',
        'technologies',
        'cover_image',
        'gallery',
        'live_url',
        'github_url',
        'repository_url',
        'status',
        'completion_date',
        'is_published',
        'order_index',
    ];

    protected $casts = [
        'features' => 'array',
        'technologies' => 'array',
        'gallery' => 'array',
        'is_published' => 'boolean',
        'completion_date' => 'date',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class, 'project_service');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    public function updates(): HasMany
    {
        return $this->hasMany(ProjectUpdate::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ProjectAttachment::class);
    }

    /**
     * All gallery images for this project.
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProjectImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * The single designated featured image for this project.
     */
    public function featuredImage(): HasOne
    {
        return $this->hasOne(ProjectImage::class)->where('is_featured', true);
    }

    /**
     * Resolves the primary image (featured image, first gallery image, or null).
     */
    public function getPrimaryImageAttribute(): ?ProjectImage
    {
        if ($this->relationLoaded('featuredImage') && $this->featuredImage) {
            return $this->featuredImage;
        }

        if ($this->relationLoaded('images')) {
            return $this->images->firstWhere('is_featured', true) ?? $this->images->first();
        }

        return $this->featuredImage()->first() ?? $this->images()->first();
    }

    /**
     * Determine if the project has either a GitHub or Live URL configured.
     */
    public function hasExternalLinks(): bool
    {
        return !empty($this->github_url) || !empty($this->live_url);
    }

    /**
     * Determine if the project has a valid GitHub repository URL.
     */
    public function hasGithubLink(): bool
    {
        return !empty($this->github_url);
    }

    /**
     * Determine if the project has a valid live deployment URL.
     */
    public function hasLiveLink(): bool
    {
        return !empty($this->live_url);
    }

    /**
     * Delete all storage files and project directory when project is deleted.
     */
    protected static function booted(): void
    {
        static::deleting(function (Project $project) {
            // When hard deleting, clean up all files and directory
            if ($project->isForceDeleting()) {
                foreach ($project->images()->get() as $image) {
                    $image->deleteFiles();
                }
                $projectDir = config('project_images.base_directory', 'projects') . "/project-{$project->id}";
                Storage::disk(config('project_images.disk', 'public'))->deleteDirectory($projectDir);
            }
        });
    }
}
