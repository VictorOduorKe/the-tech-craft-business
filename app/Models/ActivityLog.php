<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    public $timestamps = false;

    /**
     * Standard activity event types.
     */
    public const EVENT_CREATE = 'CREATE';
    public const EVENT_UPDATE = 'UPDATE';
    public const EVENT_DELETE = 'DELETE';
    public const EVENT_VIEW = 'VIEW';
    public const EVENT_LOGIN = 'LOGIN';
    public const EVENT_LOGOUT = 'LOGOUT';
    public const EVENT_LOGIN_FAILED = 'LOGIN_FAILED';
    public const EVENT_PASSWORD_RESET = 'PASSWORD_RESET';
    public const EVENT_MFA_VERIFIED = 'MFA_VERIFIED';
    public const EVENT_FILE_UPLOAD = 'FILE_UPLOAD';
    public const EVENT_FILE_DELETE = 'FILE_DELETE';
    public const EVENT_PUBLISH = 'PUBLISH';
    public const EVENT_UNPUBLISH = 'UNPUBLISH';
    public const EVENT_EXPORT = 'EXPORT';
    public const EVENT_IMPORT = 'IMPORT';
    public const EVENT_APPROVAL = 'APPROVAL';
    public const EVENT_REJECTION = 'REJECTION';
    public const EVENT_SYSTEM_ERROR = 'SYSTEM_ERROR';

    /**
     * Standard activity modules.
     */
    public const MODULE_PROJECTS = 'projects';
    public const MODULE_SERVICES = 'services';
    public const MODULE_ARTICLES = 'articles';
    public const MODULE_TESTIMONIALS = 'testimonials';
    public const MODULE_FOUNDERS = 'founders';
    public const MODULE_USERS = 'users';
    public const MODULE_AUTH = 'auth';
    public const MODULE_NETWORK = 'network';
    public const MODULE_INQUIRIES = 'inquiries';
    public const MODULE_APPLICATIONS = 'applications';
    public const MODULE_SETTINGS = 'settings';
    public const MODULE_SYSTEM = 'system';

    protected $fillable = [
        'user_id',
        'action',
        'event_type',
        'module',
        'subject_type',
        'subject_id',
        'description',
        'status',
        'correlation_id',
        'ip_address',
        'user_agent',
        'payload',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Sensitive payload field blacklist for data privacy and security.
     */
    protected static array $sensitiveKeys = [
        'password',
        'password_confirmation',
        'current_password',
        'secret',
        'token',
        'api_key',
        'auth_token',
        'authorization',
        'credit_card',
        'card_number',
        'cvv',
        'otp',
        'remember_token',
        'access_token',
        'refresh_token',
        'session_id',
        'app_key',
        'db_password',
    ];

    /**
     * Safely sanitize and redact sensitive keys from any metadata array recursively.
     */
    public static function sanitizeMetadata(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }

        $sanitized = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string) $key);

            // Check if key matches sensitive patterns
            $isSensitive = false;
            foreach (self::$sensitiveKeys as $sensitive) {
                if ($lowerKey === $sensitive || str_contains($lowerKey, $sensitive)) {
                    $isSensitive = true;
                    break;
                }
            }

            if ($isSensitive) {
                $sanitized[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $sanitized[$key] = self::sanitizeMetadata($value);
            } elseif (is_string($value) && strlen($value) > 2000) {
                $sanitized[$key] = substr($value, 0, 2000) . '... [TRUNCATED]';
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }

    /**
     * Primary structured recording method for comprehensive audit and operational telemetry.
     */
    public static function record(array $data): ?self
    {
        $resolvedUserId = $data['user_id'] ?? (auth()->check() ? auth()->id() : null);

        // Foreign key integrity check: ensure referenced user exists
        if ($resolvedUserId !== null && ! User::where('id', $resolvedUserId)->exists()) {
            $resolvedUserId = null;
        }

        $action = $data['action'] ?? ($data['event_type'] ?? 'OPERATION');
        $module = $data['module'] ?? self::inferModule($action);
        $eventType = $data['event_type'] ?? self::inferEventType($action);
        $status = $data['status'] ?? (str_contains(strtolower($action), 'failed') || str_contains(strtolower($action), 'error') ? 'failed' : 'success');
        
        $subject = $data['subject'] ?? null;
        $subjectType = $subject instanceof Model ? get_class($subject) : ($data['subject_type'] ?? null);
        $subjectId = $subject instanceof Model ? $subject->getKey() : ($data['subject_id'] ?? null);

        $description = $data['description'] ?? self::buildDescription($action, $eventType, $module, $subject, $data['metadata'] ?? $data['payload'] ?? null);
        $metadata = self::sanitizeMetadata($data['metadata'] ?? $data['payload'] ?? null);
        $correlationId = $data['correlation_id'] ?? request()?->header('X-Correlation-ID') ?? request()?->header('X-Request-ID') ?? (string) Str::uuid();

        try {
            return self::create([
                'user_id' => $resolvedUserId,
                'action' => $action,
                'event_type' => $eventType,
                'module' => $module,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'description' => substr($description, 0, 500),
                'status' => $status,
                'correlation_id' => substr((string) $correlationId, 0, 64),
                'ip_address' => request()?->ip(),
                'user_agent' => substr((string) request()?->userAgent(), 0, 255),
                'payload' => $metadata,
                'metadata' => $metadata,
                'created_at' => $data['created_at'] ?? now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('ActivityLog failed to record entry: ' . $e->getMessage(), [
                'action' => $action,
                'userId' => $resolvedUserId,
            ]);

            return null;
        }
    }

    /**
     * Backward-compatible legacy log signature.
     * Automatically derives module, event_type, description, and status.
     */
    public static function log(string $action, ?Model $subject = null, ?array $payload = null, ?int $userId = null): ?self
    {
        return self::record([
            'action' => $action,
            'subject' => $subject,
            'metadata' => $payload,
            'user_id' => $userId,
        ]);
    }

    /**
     * Infer the administrative/business module from an action string.
     */
    public static function inferModule(string $action): string
    {
        $a = strtolower($action);

        if (str_starts_with($a, 'project.') || str_contains($a, 'project')) {
            return self::MODULE_PROJECTS;
        }
        if (str_starts_with($a, 'service.') || str_contains($a, 'service')) {
            return self::MODULE_SERVICES;
        }
        if (str_starts_with($a, 'article.') || str_contains($a, 'article')) {
            return self::MODULE_ARTICLES;
        }
        if (str_starts_with($a, 'testimonial.') || str_contains($a, 'testimonial')) {
            return self::MODULE_TESTIMONIALS;
        }
        if (str_starts_with($a, 'founder.') || str_contains($a, 'founder')) {
            return self::MODULE_FOUNDERS;
        }
        if (str_starts_with($a, 'auth.') || str_contains($a, 'login') || str_contains($a, 'logout')) {
            return self::MODULE_AUTH;
        }
        if (str_starts_with($a, 'user.') || str_starts_with($a, 'invitation.') || str_contains($a, 'user')) {
            return self::MODULE_USERS;
        }
        if (str_starts_with($a, 'inquiry.') || str_contains($a, 'inquiry')) {
            return self::MODULE_INQUIRIES;
        }
        if (str_starts_with($a, 'application.') || str_contains($a, 'collaboration') || str_contains($a, 'collaborator') || str_contains($a, 'partner')) {
            return self::MODULE_NETWORK;
        }
        if (str_contains($a, 'business_') || str_contains($a, 'settings') || str_contains($a, 'managed_link') || str_contains($a, 'managed_icon')) {
            return self::MODULE_SETTINGS;
        }

        return self::MODULE_SYSTEM;
    }

    /**
     * Infer the normalized event type from an action string.
     */
    public static function inferEventType(string $action): string
    {
        $a = strtolower($action);

        if (str_contains($a, 'login_failed') || $a === 'auth.failed') {
            return self::EVENT_LOGIN_FAILED;
        }
        if ($a === 'auth.login' || str_contains($a, 'login')) {
            return self::EVENT_LOGIN;
        }
        if ($a === 'auth.logout' || str_contains($a, 'logout')) {
            return self::EVENT_LOGOUT;
        }
        if (str_contains($a, 'password_reset')) {
            return self::EVENT_PASSWORD_RESET;
        }
        if (str_contains($a, 'mfa')) {
            return self::EVENT_MFA_VERIFIED;
        }
        if (str_contains($a, 'approved') || str_contains($a, 'approval')) {
            return self::EVENT_APPROVAL;
        }
        if (str_contains($a, 'rejected') || str_contains($a, 'rejection')) {
            return self::EVENT_REJECTION;
        }
        if (str_contains($a, 'upload') || str_contains($a, 'uploaded')) {
            return self::EVENT_FILE_UPLOAD;
        }
        if (str_contains($a, 'attachment_deleted') || str_contains($a, 'image.deleted') || str_contains($a, 'file_deleted')) {
            return self::EVENT_FILE_DELETE;
        }
        if (str_contains($a, 'unpublish')) {
            return self::EVENT_UNPUBLISH;
        }
        if (str_contains($a, 'publish')) {
            return self::EVENT_PUBLISH;
        }
        if (str_contains($a, 'created') || str_contains($a, 'create_') || str_ends_with($a, '.create') || str_ends_with($a, '.store') || str_contains($a, 'submitted')) {
            return self::EVENT_CREATE;
        }
        if (str_contains($a, 'updated') || str_contains($a, 'update_') || str_ends_with($a, '.update') || str_contains($a, 'toggled') || str_contains($a, 'reordered')) {
            return self::EVENT_UPDATE;
        }
        if (str_contains($a, 'deleted') || str_contains($a, 'delete_') || str_ends_with($a, '.destroy') || str_contains($a, 'purged')) {
            return self::EVENT_DELETE;
        }
        if (str_contains($a, 'error') || str_contains($a, 'failed') || str_contains($a, 'exception')) {
            return self::EVENT_SYSTEM_ERROR;
        }

        return self::EVENT_UPDATE;
    }

    /**
     * Generate human-readable operational description.
     */
    protected static function buildDescription(string $action, string $eventType, string $module, ?Model $subject, ?array $metadata): string
    {
        $subjectName = null;
        if ($subject) {
            $subjectName = $subject->name ?? $subject->title ?? $subject->organization_name ?? $subject->client_name ?? $subject->label ?? $subject->platform ?? ('#' . $subject->getKey());
        } elseif ($metadata) {
            $subjectName = $metadata['name'] ?? $metadata['title'] ?? $metadata['client_name'] ?? $metadata['label'] ?? $metadata['platform'] ?? null;
        }

        $moduleLabel = ucfirst($module);

        switch ($eventType) {
            case self::EVENT_LOGIN:
                return 'User authenticated successfully';
            case self::EVENT_LOGOUT:
                return 'User signed out from session';
            case self::EVENT_LOGIN_FAILED:
                return 'Failed login attempt';
            case self::EVENT_CREATE:
                return $subjectName ? "Created {$module} entry: {$subjectName}" : "Created new {$module} record";
            case self::EVENT_UPDATE:
                return $subjectName ? "Updated {$module} entry: {$subjectName}" : "Updated {$module} configuration";
            case self::EVENT_DELETE:
                return $subjectName ? "Deleted {$module} entry: {$subjectName}" : "Deleted {$module} record";
            case self::EVENT_APPROVAL:
                return $subjectName ? "Approved {$module} item: {$subjectName}" : "Approved item";
            case self::EVENT_REJECTION:
                return $subjectName ? "Rejected {$module} item: {$subjectName}" : "Rejected item";
            case self::EVENT_FILE_UPLOAD:
                return $subjectName ? "Uploaded media asset for: {$subjectName}" : "Uploaded file asset";
            case self::EVENT_FILE_DELETE:
                return "Deleted file or media attachment";
            case self::EVENT_SYSTEM_ERROR:
                return $metadata['message'] ?? "Operational exception in {$module}";
            default:
                return ucwords(str_replace(['.', '_'], ' ', $action));
        }
    }

    // Query Scopes for Fast Database Filtering
    public function scopeModule(Builder $query, ?string $module): Builder
    {
        return $module ? $query->where('module', $module) : $query;
    }

    public function scopeEventType(Builder $query, ?string $eventType): Builder
    {
        return $eventType ? $query->where('event_type', $eventType) : $query;
    }

    public function scopeStatus(Builder $query, ?string $status): Builder
    {
        return $status ? $query->where('status', $status) : $query;
    }

    public function scopeUser(Builder $query, ?int $userId): Builder
    {
        return $userId ? $query->where('user_id', $userId) : $query;
    }

    public function scopeDateRange(Builder $query, $startDate, $endDate): Builder
    {
        if ($startDate) {
            $query->where('created_at', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('created_at', '<=', $endDate);
        }
        return $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('description', 'LIKE', "%{$term}%")
                ->orWhere('action', 'LIKE', "%{$term}%")
                ->orWhere('module', 'LIKE', "%{$term}%")
                ->orWhere('correlation_id', 'LIKE', "%{$term}%")
                ->orWhere('ip_address', 'LIKE', "%{$term}%")
                ->orWhereHas('user', function (Builder $uq) use ($term) {
                    $uq->where('name', 'LIKE', "%{$term}%")
                        ->orWhere('email', 'LIKE', "%{$term}%");
                });
        });
    }
}
