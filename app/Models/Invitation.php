<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Invitation extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_REVOKED = 'revoked';

    public const CATEGORY_PARTNER = 'partner';
    public const CATEGORY_COLLABORATOR = 'collaborator';
    public const CATEGORY_VOLUNTEER = 'volunteer';
    public const CATEGORY_ADMIN = 'admin';
    public const CATEGORY_STAFF = 'staff';

    protected $fillable = [
        'application_id',
        'user_id',
        'email',
        'name',
        'category',
        'token_hash',
        'status',
        'invited_by',
        'expires_at',
        'accepted_at',
        'revoked_at',
        'metadata',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'accepted_at' => 'datetime',
        'revoked_at' => 'datetime',
        'metadata' => 'array',
    ];

    /**
     * Relationship: The originating application, if any.
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    /**
     * Relationship: The user account created/associated, if accepted or pre-existing.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Relationship: The administrator or operator who issued the invitation.
     */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * Generate a cryptographically secure random plaintext token.
     */
    public static function generatePlainToken(): string
    {
        return Str::random(64);
    }

    /**
     * Hash the plaintext token using SHA-256 for secure database storage.
     */
    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    /**
     * Determine if the invitation is currently pending and unexpired.
     */
    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING && $this->expires_at->isFuture();
    }

    /**
     * Determine if the invitation has expired.
     */
    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED || ($this->status === self::STATUS_PENDING && $this->expires_at->isPast());
    }

    /**
     * Determine if the invitation has been accepted.
     */
    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    /**
     * Determine if the invitation was revoked.
     */
    public function isRevoked(): bool
    {
        return $this->status === self::STATUS_REVOKED;
    }

    /**
     * Formatted display label for the category.
     */
    public function categoryLabel(): string
    {
        return match ($this->category) {
            self::CATEGORY_PARTNER => 'Business Partner',
            self::CATEGORY_COLLABORATOR => 'Technical Collaborator',
            self::CATEGORY_VOLUNTEER => 'Community Volunteer',
            self::CATEGORY_ADMIN => 'Platform Administrator',
            self::CATEGORY_STAFF => 'Platform Staff',
            default => ucfirst($this->category),
        };
    }

    /**
     * Scope: Active pending invitations.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING)
            ->where('expires_at', '>', now());
    }

    /**
     * Scope: Accepted invitations.
     */
    public function scopeAccepted(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACCEPTED);
    }

    /**
     * Scope: Expired invitations.
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where('status', self::STATUS_EXPIRED)
                ->orWhere(function (Builder $sub) {
                    $sub->where('status', self::STATUS_PENDING)
                        ->where('expires_at', '<=', now());
                });
        });
    }

    /**
     * Scope: Revoked invitations.
     */
    public function scopeRevoked(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_REVOKED);
    }

    /**
     * Scope: Filter by category.
     */
    public function scopeCategory(Builder $query, ?string $category): Builder
    {
        return $category ? $query->where('category', $category) : $query;
    }

    /**
     * Scope: Search by applicant name or email.
     */
    public function scopeSearch(Builder $query, ?string $search): Builder
    {
        if (empty($search)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }
}
