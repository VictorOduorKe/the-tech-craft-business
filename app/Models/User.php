<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'status',
        'blocked_at',
        'blocked_by',
        'blocked_reason',
        'last_login_at',
        'invitation_token',
        'invitation_expires_at',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'invitation_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'blocked_at' => 'datetime',
            'invitation_expires_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'status' => UserStatus::class,
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SUPER_ADMIN;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [UserRole::SUPER_ADMIN, UserRole::ADMIN], true);
    }

    public function isCollaborator(): bool
    {
        return $this->role === UserRole::COLLABORATOR;
    }

    public function isPartner(): bool
    {
        return $this->role === UserRole::PARTNER;
    }

    public function isVolunteer(): bool
    {
        return $this->role === UserRole::VOLUNTEER;
    }

    public function isBlocked(): bool
    {
        return $this->status === UserStatus::BLOCKED
            || $this->status === UserStatus::SUSPENDED
            || !is_null($this->blocked_at);
    }

    public function block(User $admin, string $reason): void
    {
        $this->forceFill([
            'status' => UserStatus::BLOCKED,
            'blocked_at' => now(),
            'blocked_by' => $admin->id,
            'blocked_reason' => $reason,
            'remember_token' => null,
        ])->save();
    }

    public function unblock(): void
    {
        $this->update([
            'status' => UserStatus::ACTIVE,
            'blocked_at' => null,
            'blocked_by' => null,
            'blocked_reason' => null,
        ]);
    }

    public function blockedByAdmin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'blocked_by');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Invitation::class);
    }

    public function hasRole(UserRole|string|array $roles): bool
    {
        if ($this->role === UserRole::SUPER_ADMIN) {
            return true;
        }

        $roles = is_array($roles) ? $roles : [$roles];

        foreach ($roles as $role) {
            $value = $role instanceof UserRole ? $role->value : $role;
            if ($this->role->value === $value) {
                return true;
            }
        }

        return false;
    }

    public function isActive(): bool
    {
        return $this->status === UserStatus::ACTIVE;
    }

    public function generateInvitationToken(int $daysValid = 7): string
    {
        $this->invitation_token = Str::random(40);
        $this->invitation_expires_at = now()->addDays($daysValid);
        $this->status = UserStatus::PENDING_INVITATION;
        $this->save();

        return $this->invitation_token;
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function collaboratorProfile(): HasOne
    {
        return $this->hasOne(CollaboratorProfile::class);
    }

    public function partnerProfile(): HasOne
    {
        return $this->hasOne(PartnerProfile::class);
    }

    public function projectAssignments(): HasMany
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    public function assignedProjects(): BelongsToMany
    {
        return $this->belongsToMany(Project::class, 'project_assignments')
            ->withPivot(['role_in_project', 'status', 'assigned_at', 'notes'])
            ->withTimestamps();
    }
}
