<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CollaborationSetting;
use Illuminate\Support\Facades\DB;

class CollaborationManager
{
    /**
     * Check if collaborator applications are currently accepting submissions.
     */
    public function isOpen(): bool
    {
        return CollaborationSetting::isOpen();
    }

    /**
     * Retrieve the current collaboration setting model.
     */
    public function getSetting(): CollaborationSetting
    {
        return CollaborationSetting::current();
    }

    /**
     * Retrieve current authoritative status string.
     */
    public function getStatus(): string
    {
        return $this->getSetting()->getStatusString();
    }

    /**
     * Count currently approved collaborator applications.
     */
    public function getApprovedCount(): int
    {
        return CollaborationSetting::approvedCount();
    }

    /**
     * Explicitly open collaboration applications.
     */
    public function open(int $adminId): array
    {
        return DB::transaction(function () use ($adminId) {
            $setting = CollaborationSetting::lockForUpdate()->first();

            if (! $setting) {
                $setting = CollaborationSetting::create([
                    'is_open' => false,
                    'required_collaborators' => 5,
                ]);
            }

            $approvedCount = Application::where('type', 'collaborator')
                ->where('status', 'approved')
                ->count();

            if ($approvedCount >= $setting->required_collaborators) {
                return [
                    'success' => false,
                    'message' => "Cannot open applications: approved collaborators ({$approvedCount}) has reached or exceeded current capacity ({$setting->required_collaborators}). Please increase capacity first.",
                ];
            }

            $setting->update([
                'is_open' => true,
                'opened_at' => now(),
                'closed_at' => null,
                'closure_reason' => null,
                'updated_by' => $adminId,
            ]);

            ActivityLog::log('collaboration.opened', $setting, [
                'required_collaborators' => $setting->required_collaborators,
                'approved_count' => $approvedCount,
            ]);

            return [
                'success' => true,
                'message' => 'Collaboration applications are now OPEN.',
            ];
        });
    }

    /**
     * Explicitly close collaboration applications with an optional reason.
     */
    public function close(?string $reason, int $adminId): array
    {
        return DB::transaction(function () use ($reason, $adminId) {
            $setting = CollaborationSetting::lockForUpdate()->first();

            if (! $setting) {
                $setting = CollaborationSetting::create([
                    'is_open' => false,
                    'required_collaborators' => 5,
                ]);
            }

            $normalizedReason = $reason ? trim($reason) : 'Recruitment paused';

            $setting->update([
                'is_open' => false,
                'closure_reason' => $normalizedReason,
                'closed_at' => now(),
                'updated_by' => $adminId,
            ]);

            ActivityLog::log('collaboration.closed', $setting, [
                'reason' => $normalizedReason,
            ]);

            return [
                'success' => true,
                'message' => 'Collaboration applications have been CLOSED.',
            ];
        });
    }

    /**
     * Update required collaborator capacity.
     */
    public function updateCapacity(int $capacity, int $adminId): array
    {
        if ($capacity <= 0) {
            return [
                'success' => false,
                'message' => 'Capacity must be a positive integer greater than zero.',
            ];
        }

        return DB::transaction(function () use ($capacity, $adminId) {
            $setting = CollaborationSetting::lockForUpdate()->first();

            if (! $setting) {
                $setting = CollaborationSetting::create([
                    'is_open' => false,
                    'required_collaborators' => $capacity,
                ]);
            } else {
                $setting->update([
                    'required_collaborators' => $capacity,
                    'updated_by' => $adminId,
                ]);
            }

            $approvedCount = Application::where('type', 'collaborator')
                ->where('status', 'approved')
                ->count();

            // If capacity is reached and form was open, close it automatically
            if ($setting->is_open && $approvedCount >= $capacity) {
                $setting->update([
                    'is_open' => false,
                    'closure_reason' => 'capacity_reached',
                    'closed_at' => now(),
                ]);

                ActivityLog::log('collaboration.capacity_reached', $setting, [
                    'approved_count' => $approvedCount,
                    'capacity' => $capacity,
                ]);

                return [
                    'success' => true,
                    'message' => "Capacity updated to {$capacity}. Since approved count ({$approvedCount}) has reached capacity, applications were automatically closed.",
                ];
            }

            ActivityLog::log('collaboration.capacity_updated', $setting, [
                'capacity' => $capacity,
                'approved_count' => $approvedCount,
            ]);

            return [
                'success' => true,
                'message' => "Capacity updated to {$capacity} collaborators.",
            ];
        });
    }

    /**
     * Idempotent capacity check and automatic closure during approval workflows.
     * Must be invoked inside a transaction.
     */
    public function checkAndEnforceCapacity(?int $adminId = null): bool
    {
        $setting = CollaborationSetting::lockForUpdate()->first();

        if (! $setting || ! $setting->is_open) {
            return false;
        }

        $approvedCount = Application::where('type', 'collaborator')
            ->where('status', 'approved')
            ->count();

        if ($approvedCount >= $setting->required_collaborators) {
            $setting->update([
                'is_open' => false,
                'closure_reason' => 'capacity_reached',
                'closed_at' => now(),
                'updated_by' => $adminId ?: auth()->id(),
            ]);

            ActivityLog::log('collaboration.capacity_reached', $setting, [
                'approved_count' => $approvedCount,
                'capacity' => $setting->required_collaborators,
            ]);

            return true;
        }

        return false;
    }
}

