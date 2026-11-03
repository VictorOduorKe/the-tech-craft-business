<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Log;

class ActivityLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'action',
        'subject_type',
        'subject_id',
        'ip_address',
        'user_agent',
        'payload',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Safely record an activity log entry with foreign key validation and fail-safe handling.
     */
    public static function log(string $action, ?Model $subject = null, ?array $payload = null, ?int $userId = null): ?self
    {
        $resolvedUserId = $userId;

        // If no explicit userId is provided, only use auth()->id() if the user is genuinely authenticated
        if ($resolvedUserId === null && auth()->check()) {
            $resolvedUserId = auth()->id();
        }

        // Validate that the user actually exists in the database to prevent foreign key constraint failures (SQLSTATE 23000 / 1452)
        if ($resolvedUserId !== null && ! User::where('id', $resolvedUserId)->exists()) {
            $resolvedUserId = null;
        }

        try {
            return self::create([
                'user_id' => $resolvedUserId,
                'action' => $action,
                'subject_type' => $subject ? get_class($subject) : null,
                'subject_id' => $subject?->getKey(),
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 255),
                'payload' => $payload,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ActivityLog failed to record entry: ' . $e->getMessage(), [
                'action' => $action,
                'userId' => $resolvedUserId,
            ]);

            return null;
        }
    }
}
