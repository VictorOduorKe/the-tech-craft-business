<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CollaboratorProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'title',
        'bio',
        'years_of_experience',
        'skills',
        'portfolio_url',
        'github_url',
        'linkedin_url',
        'availability_status',
        'is_published',
        'avatar_path',
    ];

    protected $casts = [
        'skills' => 'array',
        'is_published' => 'boolean',
        'years_of_experience' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
