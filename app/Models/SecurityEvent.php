<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SecurityEvent extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_type',
        'severity',
        'account_identifier',
        'ip_address',
        'user_agent',
        'metadata',
        'is_reviewed',
        'reviewed_by',
        'reviewed_at',
        'admin_notes',
    ];

    protected $casts = [
        'metadata' => 'array',
        'is_reviewed' => 'boolean',
        'reviewed_at' => 'datetime',
    ];

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(SecurityAlertNotification::class, 'security_event_id');
    }

    /**
     * Mask an email address or username for secure public/audit storage.
     * e.g. "admin@thetechcraft.co.ke" becomes "ad***@thetechcraft.co.ke"
     */
    public static function maskIdentifier(?string $identifier): ?string
    {
        if (empty($identifier)) {
            return null;
        }

        $identifier = trim($identifier);

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            [$name, $domain] = explode('@', $identifier, 2);
            $length = strlen($name);
            if ($length <= 2) {
                $maskedName = substr($name, 0, 1) . '***';
            } else {
                $maskedName = substr($name, 0, 2) . '***' . substr($name, -1);
            }
            return $maskedName . '@' . $domain;
        }

        $length = strlen($identifier);
        if ($length <= 2) {
            return substr($identifier, 0, 1) . '***';
        }

        return substr($identifier, 0, 2) . '***' . substr($identifier, -1);
    }
}

