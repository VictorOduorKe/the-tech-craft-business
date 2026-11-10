<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\AccountInvitationMail;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CollaboratorProfile;
use App\Models\Invitation;
use App\Models\PartnerProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use InvalidArgumentException;

class InvitationService
{
    /**
     * Issue and email an account invitation for an approved application.
     *
     * @return array{invitation: Invitation, plain_token: string, mail_sent: bool, message: string}
     */
    public function createAndSendInvitation(Application $application, User $sender, int $hoursValid = 72): array
    {
        if ($application->status !== 'approved') {
            throw new InvalidArgumentException("Only approved applications can receive account invitations. Application #{$application->id} has status '{$application->status}'.");
        }

        $plainToken = Invitation::generatePlainToken();
        $tokenHash = Invitation::hashToken($plainToken);

        $category = match ($application->type) {
            'partner' => Invitation::CATEGORY_PARTNER,
            'volunteer' => Invitation::CATEGORY_VOLUNTEER,
            default => Invitation::CATEGORY_COLLABORATOR,
        };

        $invitation = DB::transaction(function () use ($application, $sender, $plainToken, $tokenHash, $category, $hoursValid) {
            // Invalidate any previously active pending invitations for this email/application
            Invitation::where('email', $application->email)
                ->where('status', Invitation::STATUS_PENDING)
                ->update([
                    'status' => Invitation::STATUS_REVOKED,
                    'revoked_at' => now(),
                ]);

            // Ensure an onboarding user record exists in pending status if user doesn't already exist
            $user = User::where('email', $application->email)->first();
            if (! $user) {
                $role = match ($category) {
                    Invitation::CATEGORY_PARTNER => UserRole::PARTNER,
                    Invitation::CATEGORY_VOLUNTEER => UserRole::VOLUNTEER,
                    default => UserRole::COLLABORATOR,
                };

                $user = User::create([
                    'name' => $application->name,
                    'email' => $application->email,
                    'phone' => $application->phone,
                    'password' => Hash::make(Str::random(32)),
                    'role' => $role,
                    'status' => UserStatus::PENDING_INVITATION,
                ]);
            }

            return Invitation::create([
                'application_id' => $application->id,
                'user_id' => $user->id,
                'email' => $application->email,
                'name' => $application->name,
                'category' => $category,
                'token_hash' => $tokenHash,
                'status' => Invitation::STATUS_PENDING,
                'invited_by' => $sender->id,
                'expires_at' => now()->addHours($hoursValid),
                'metadata' => [
                    'application_type' => $application->type,
                    'ip_origin' => request()?->ip(),
                ],
            ]);
        });

        // Send branded invitation email
        $mailSent = false;
        try {
            Mail::to($invitation->email)->send(new AccountInvitationMail($invitation, $plainToken));
            $mailSent = true;
        } catch (\Throwable $e) {
            Log::error("Failed to send invitation email to {$invitation->email}: " . $e->getMessage());
        }

        ActivityLog::record([
            'user_id' => $sender->id,
            'event_type' => ActivityLog::EVENT_CREATE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Account invitation issued for {$invitation->categoryLabel()} '{$invitation->name}' <{$invitation->email}>",
            'status' => $mailSent ? 'success' : 'warning',
            'metadata' => [
                'invitation_id' => $invitation->id,
                'application_id' => $application->id,
                'email' => $invitation->email,
                'category' => $invitation->category,
                'expires_at' => $invitation->expires_at->toIso8601String(),
                'email_delivered' => $mailSent,
            ],
        ]);

        return [
            'invitation' => $invitation,
            'plain_token' => $plainToken,
            'mail_sent' => $mailSent,
            'message' => $mailSent
                ? "Invitation sent to {$invitation->email}."
                : "Invitation created for {$invitation->email}, but email delivery encountered an issue.",
        ];
    }

    /**
     * Send invitations in bulk to multiple approved applications.
     *
     * @param  array<int>  $applicationIds
     * @return array{sent_count: int, failed_count: int, errors: array<string>}
     */
    public function sendBulkInvitations(array $applicationIds, User $sender): array
    {
        $applications = Application::whereIn('id', $applicationIds)
            ->where('status', 'approved')
            ->get();

        $sentCount = 0;
        $failedCount = 0;
        $errors = [];

        foreach ($applications as $app) {
            try {
                $this->createAndSendInvitation($app, $sender);
                $sentCount++;
            } catch (\Throwable $e) {
                $failedCount++;
                $errors[] = "Application #{$app->id} ({$app->email}): " . $e->getMessage();
            }
        }

        return [
            'sent_count' => $sentCount,
            'failed_count' => $failedCount,
            'errors' => $errors,
        ];
    }

    /**
     * Resend an invitation, invalidating the previous token.
     *
     * @return array{invitation: Invitation, plain_token: string, mail_sent: bool}
     */
    public function resendInvitation(Invitation $invitation, User $sender, int $hoursValid = 72): array
    {
        $plainToken = Invitation::generatePlainToken();
        $tokenHash = Invitation::hashToken($plainToken);

        $newInvitation = DB::transaction(function () use ($invitation, $sender, $tokenHash, $hoursValid) {
            // Revoke current invitation
            $invitation->update([
                'status' => Invitation::STATUS_REVOKED,
                'revoked_at' => now(),
            ]);

            // Create replacement invitation
            return Invitation::create([
                'application_id' => $invitation->application_id,
                'user_id' => $invitation->user_id,
                'email' => $invitation->email,
                'name' => $invitation->name,
                'category' => $invitation->category,
                'token_hash' => $tokenHash,
                'status' => Invitation::STATUS_PENDING,
                'invited_by' => $sender->id,
                'expires_at' => now()->addHours($hoursValid),
                'metadata' => array_merge($invitation->metadata ?? [], [
                    'replaced_invitation_id' => $invitation->id,
                    'resent_at' => now()->toIso8601String(),
                ]),
            ]);
        });

        $mailSent = false;
        try {
            Mail::to($newInvitation->email)->send(new AccountInvitationMail($newInvitation, $plainToken));
            $mailSent = true;
        } catch (\Throwable $e) {
            Log::error("Failed to resend invitation email to {$newInvitation->email}: " . $e->getMessage());
        }

        ActivityLog::record([
            'user_id' => $sender->id,
            'event_type' => ActivityLog::EVENT_UPDATE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Account invitation resent to {$newInvitation->categoryLabel()} '{$newInvitation->name}' <{$newInvitation->email}>",
            'status' => $mailSent ? 'success' : 'warning',
            'metadata' => [
                'previous_invitation_id' => $invitation->id,
                'new_invitation_id' => $newInvitation->id,
                'email' => $newInvitation->email,
                'email_delivered' => $mailSent,
            ],
        ]);

        return [
            'invitation' => $newInvitation,
            'plain_token' => $plainToken,
            'mail_sent' => $mailSent,
        ];
    }

    /**
     * Revoke a pending invitation.
     */
    public function revokeInvitation(Invitation $invitation, User $sender): bool
    {
        $invitation->update([
            'status' => Invitation::STATUS_REVOKED,
            'revoked_at' => now(),
        ]);

        ActivityLog::record([
            'user_id' => $sender->id,
            'event_type' => ActivityLog::EVENT_DELETE,
            'module' => ActivityLog::MODULE_USERS,
            'description' => "Account invitation revoked for '{$invitation->name}' <{$invitation->email}>",
            'status' => 'success',
            'metadata' => [
                'invitation_id' => $invitation->id,
                'email' => $invitation->email,
            ],
        ]);

        return true;
    }

    /**
     * Validate and retrieve an invitation by its plaintext token.
     */
    public function findValidInvitation(string $rawToken): ?Invitation
    {
        $tokenHash = Invitation::hashToken($rawToken);

        $invitation = Invitation::with('application')
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $invitation || ! $invitation->isPending()) {
            return null;
        }

        return $invitation;
    }

    /**
     * Accept invitation, set password, and activate account within a transaction.
     */
    public function acceptInvitation(string $rawToken, string $password): User
    {
        $tokenHash = Invitation::hashToken($rawToken);

        $invitation = Invitation::with(['application', 'user'])
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $invitation) {
            throw new InvalidArgumentException('This invitation link is invalid.');
        }

        if ($invitation->isAccepted()) {
            throw new InvalidArgumentException('This invitation has already been accepted.');
        }

        if ($invitation->isRevoked()) {
            throw new InvalidArgumentException('This invitation has been revoked. Please request a new invitation.');
        }

        if ($invitation->isExpired()) {
            throw new InvalidArgumentException('This invitation has expired. Please request a new invitation.');
        }

        return DB::transaction(function () use ($invitation, $password) {
            $user = User::where('email', $invitation->email)->first();

            $targetRole = match ($invitation->category) {
                Invitation::CATEGORY_PARTNER => UserRole::PARTNER,
                Invitation::CATEGORY_VOLUNTEER => UserRole::VOLUNTEER,
                Invitation::CATEGORY_ADMIN => UserRole::ADMIN,
                default => UserRole::COLLABORATOR,
            };

            if (! $user) {
                // Create brand new active user
                $user = User::create([
                    'name' => $invitation->name,
                    'email' => $invitation->email,
                    'password' => Hash::make($password),
                    'role' => $targetRole,
                    'status' => UserStatus::ACTIVE,
                    'email_verified_at' => now(),
                    'last_login_at' => now(),
                ]);
            } else {
                // If user is pending invitation, update their password and activate
                if ($user->status === UserStatus::PENDING_INVITATION) {
                    $user->update([
                        'password' => Hash::make($password),
                        'status' => UserStatus::ACTIVE,
                        'email_verified_at' => $user->email_verified_at ?: now(),
                        'last_login_at' => now(),
                        'invitation_token' => null,
                        'invitation_expires_at' => null,
                    ]);
                } else {
                    // Pre-existing verified account: link role and activate if suspended,
                    // BUT DO NOT overwrite an existing account password!
                    $user->update([
                        'email_verified_at' => $user->email_verified_at ?: now(),
                        'last_login_at' => now(),
                    ]);
                }
            }

            // Ensure profile exists for partner or collaborator
            $appRecord = $invitation->application;
            if ($user->role === UserRole::COLLABORATOR) {
                $skills = (! empty($appRecord?->skills_or_services))
                    ? array_values(array_filter(array_map('trim', explode(',', $appRecord->skills_or_services))))
                    : ['Software Engineering'];

                CollaboratorProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'title' => 'Technical Collaborator',
                        'bio' => $appRecord?->message ?? 'Technical Collaborator at TheTechCraft.',
                        'years_of_experience' => 3,
                        'skills' => $skills,
                        'portfolio_url' => $appRecord?->website_or_portfolio,
                        'availability_status' => 'available',
                        'is_published' => true,
                    ]
                );
            } elseif ($user->role === UserRole::PARTNER) {
                PartnerProfile::firstOrCreate(
                    ['user_id' => $user->id],
                    [
                        'organization_name' => $appRecord?->organization_name ?: $user->name,
                        'industry' => 'Technology & Professional Services',
                        'contact_email' => $user->email,
                        'contact_phone' => $user->phone,
                        'website_url' => $appRecord?->website_or_portfolio,
                        'description' => $appRecord?->message ?? 'Business Partner with TheTechCraft.',
                        'is_published' => true,
                    ]
                );
            }

            // Mark invitation accepted and single-use invalidated
            $invitation->update([
                'status' => Invitation::STATUS_ACCEPTED,
                'accepted_at' => now(),
                'user_id' => $user->id,
            ]);

            ActivityLog::record([
                'user_id' => $user->id,
                'event_type' => ActivityLog::EVENT_UPDATE,
                'module' => ActivityLog::MODULE_AUTH,
                'description' => "Account onboarding completed and activated for '{$user->name}' <{$user->email}>",
                'status' => 'success',
                'metadata' => [
                    'invitation_id' => $invitation->id,
                    'category' => $invitation->category,
                    'role' => $user->role->value,
                ],
            ]);

            return $user;
        });
    }
}
