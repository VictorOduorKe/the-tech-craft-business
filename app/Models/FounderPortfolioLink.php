<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FounderPortfolioLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'founder_id',
        'title',
        'url',
        'description',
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

