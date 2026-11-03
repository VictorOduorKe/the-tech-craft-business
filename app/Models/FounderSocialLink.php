<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FounderSocialLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'founder_id',
        'platform_name',
        'profile_url',
        'icon_identifier',
        'accessible_label',
        'display_order',
    ];

    protected $casts = [
        'display_order' => 'integer',
    ];

    public function founder(): BelongsTo
    {
        return $this->belongsTo(Founder::class, 'founder_id');
    }
}

