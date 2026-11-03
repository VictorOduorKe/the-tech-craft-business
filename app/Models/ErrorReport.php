<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'error_uuid',
        'source',
        'severity',
        'category',
        'message',
        'stack_trace',
        'route_or_url',
        'http_status',
        'user_id',
        'occurrence_count',
        'first_seen_at',
        'last_seen_at',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'first_seen_at' => 'datetime',
        'last_seen_at' => 'datetime',
        'http_status' => 'integer',
        'occurrence_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
