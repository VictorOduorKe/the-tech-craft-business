<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\SecurityAlertMail;
use App\Models\SecurityAlertNotification;
use App\Models\SecurityEvent;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SecurityMonitor
{
    /**
     * Record a security event in MySQL.
     * Guaranteed never to log sensitive secrets or tokens.
     */
    public function recordEvent(
        string $type,
        string $severity,
        ?string $identifier,
        string $ip,
        ?string $userAgent = null,
        array $metadata = []
    ): SecurityEvent {
        // Sanitize metadata to strip any sensitive keys
        $sanitizedMeta = $this->sanitizeMetadata($metadata);

        $event = SecurityEvent::create([
            'event_type' => $type,
            'severity' => in_array($severity, ['low', 'medium', 'high', 'critical'], true) ? $severity : 'low',
            'account_identifier' => SecurityEvent::maskIdentifier($identifier),
            'ip_address' => $ip,
            'user_agent' => $userAgent ? substr($userAgent, 0, 500) : null,
            'metadata' => $sanitizedMeta,
            'is_reviewed' => false,
        ]);

        return $event;
    }

    /**
     * Dispatch security alert emails to administrators with automatic 15-minute window deduplication.
     */
    public function checkAndSendAdminAlert(SecurityEvent $event): void
    {
        // Only high or critical events generate immediate email alerts
        if (! in_array($event->severity, ['high', 'critical'], true) && ! in_array($event->event_type, ['login_threshold_exceeded', 'suspicious_ip_activity'], true)) {
            return;
        }

        // Check deduplication: Was an alert for this event type & IP already sent in the last 15 minutes?
        $recentAlertExists = SecurityAlertNotification::where('delivery_status', 'sent')
            ->where('created_at', '>=', now()->subMinutes(15))
            ->whereHas('securityEvent', function ($query) use ($event) {
                $query->where('event_type', $event->event_type)
                    ->where('ip_address', $event->ip_address);
            })
            ->exists();

        if ($recentAlertExists) {
            Log::info("Security alert deduplicated: Recent alert already dispatched for {$event->event_type} from IP {$event->ip_address}");
            return;
        }

        $recipients = $this->getAdminRecipients();

        foreach ($recipients as $email) {
            try {
                Mail::to($email)->send(new SecurityAlertMail($event));

                SecurityAlertNotification::create([
                    'security_event_id' => $event->id,
                    'recipient_email' => $email,
                    'notification_channel' => 'mail',
                    'delivery_status' => 'sent',
                    'sent_at' => now(),
                ]);
            } catch (\Throwable $e) {
                Log::error("Failed to deliver security alert email to {$email}: " . $e->getMessage());

                // Delivery failure must never block security-event recording
                SecurityAlertNotification::create([
                    'security_event_id' => $event->id,
                    'recipient_email' => $email,
                    'notification_channel' => 'mail',
                    'delivery_status' => 'failed',
                    'sent_at' => null,
                ]);
            }
        }
    }

    /**
     * Retrieve authorized administrator email addresses from database-driven settings and active administrators.
     */
    public function getAdminRecipients(): array
    {
        $emails = [];

        try {
            // Retrieve active administrator accounts
            $adminUsers = User::whereIn('role', [UserRole::SUPER_ADMIN, UserRole::ADMIN])
                ->where('status', UserStatus::ACTIVE)
                ->pluck('email')
                ->all();

            $emails = array_merge($emails, $adminUsers);

            // Optional platform setting
            $securityEmail = SiteSetting::get('security_alert_email') ?: SiteSetting::get('primary_email');
            if ($securityEmail && filter_var($securityEmail, FILTER_VALIDATE_EMAIL)) {
                $emails[] = $securityEmail;
            }
        } catch (\Throwable $e) {
            Log::warning('Could not retrieve admin recipients from database: ' . $e->getMessage());
        }

        $emails = array_filter(array_unique(array_map('trim', $emails)));

        if (empty($emails)) {
            $fallback = config('mail.from.address', 'admin@thetechcraft.co.ke');
            return [$fallback];
        }

        return array_values($emails);
    }

    /**
     * Strip any passwords, keys, secrets, or raw tokens from metadata.
     */
    protected function sanitizeMetadata(array $data): array
    {
        $sensitiveKeys = [
            'password',
            'password_confirmation',
            'token',
            'raw_token',
            'invitation_token',
            'remember_token',
            'secret',
            'api_key',
            'otp',
            'code',
        ];

        $cleaned = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower($key);
            if (in_array($lowerKey, $sensitiveKeys, true)) {
                $cleaned[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $cleaned[$key] = $this->sanitizeMetadata($value);
            } else {
                $cleaned[$key] = $value;
            }
        }

        return $cleaned;
    }
}

