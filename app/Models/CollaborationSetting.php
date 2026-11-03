<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CollaborationSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'is_open',
        'required_collaborators',
        'closure_reason',
        'closed_at',
        'opened_at',
        'updated_by',
    ];

    protected $casts = [
        'is_open' => 'boolean',
        'required_collaborators' => 'integer',
        'closed_at' => 'datetime',
        'opened_at' => 'datetime',
    ];

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    /**
     * Retrieve the active configuration or return a default closed instance if none exists.
     */
    public static function current(): self
    {
        $setting = static::first();

        if (! $setting) {
            $setting = new static([
                'is_open' => false,
                'required_collaborators' => 5,
                'closure_reason' => 'Default system state: applications closed',
                'closed_at' => now(),
            ]);
        }

        return $setting;
    }

    /**
     * Count currently approved active collaborators.
     */
    public static function approvedCount(): int
    {
        return Application::where('type', 'collaborator')
            ->where('status', 'approved')
            ->count();
    }

    /**
     * Determine whether collaboration applications are currently accepting submissions.
     */
    public static function isOpen(): bool
    {
        $setting = static::first();

        if (! $setting || ! $setting->is_open) {
            return false;
        }

        if (static::approvedCount() >= $setting->required_collaborators) {
            return false;
        }

        return true;
    }

    /**
     * Get computed remaining positions available.
     */
    public function remainingPositions(): int
    {
        return max(0, $this->required_collaborators - static::approvedCount());
    }

    /**
     * Get authoritative status string: OPEN, CLOSED, AUTOMATICALLY CLOSED, or CAPACITY REACHED.
     */
    public function getStatusString(): string
    {
        $approved = static::approvedCount();

        if (! $this->is_open) {
            if ($this->closure_reason === 'capacity_reached') {
                return 'CAPACITY REACHED';
            }
            if ($this->closure_reason === 'automatically_closed') {
                return 'AUTOMATICALLY CLOSED';
            }
            return 'CLOSED';
        }

        if ($approved >= $this->required_collaborators) {
            return 'CAPACITY REACHED';
        }

        return 'OPEN';
    }
}

