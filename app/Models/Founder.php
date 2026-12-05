<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Founder extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'role',
        'short_description',
        'phone',
        'profile_image',
        'display_order',
        'is_active',
    ];

    protected $casts = [
        'display_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function socialLinks(): HasMany
    {
        return $this->hasMany(FounderSocialLink::class, 'founder_id')
            ->orderBy('display_order')
            ->orderBy('id');
    }

    public function portfolioLinks(): HasMany
    {
        return $this->hasMany(FounderPortfolioLink::class, 'founder_id')
            ->orderBy('display_order')
            ->orderBy('id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('display_order')->orderBy('id');
    }

    /**
     * Resolve public URL for uploaded profile image if present.
     */
    public function getImageUrlAttribute(): ?string
    {
        if (empty($this->profile_image)) {
            return null;
        }

        if (Storage::disk('public')->exists($this->profile_image)) {
            return Storage::disk('public')->url($this->profile_image);
        }

        return asset('storage/' . $this->profile_image);
    }

    /**
     * Generate fallback initials from full name.
     */
    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim($this->name));
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= strtoupper(mb_substr($word, 0, 1));
        }

        return $initials ?: 'TC';
    }

    /**
     * Clean up associated profile image file on deletion.
     */
    protected static function booted(): void
    {
        static::deleting(function (Founder $founder) {
            if ($founder->profile_image && Storage::disk('public')->exists($founder->profile_image)) {
                Storage::disk('public')->delete($founder->profile_image);
            }
        });
    }
}

