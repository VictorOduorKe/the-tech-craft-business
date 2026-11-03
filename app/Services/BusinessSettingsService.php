<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Cache;

class BusinessSettingsService
{
    public const CACHE_KEY = 'business_settings_all';
    public const CACHE_TTL = 86400; // 24 hours

    /**
     * Retrieve all settings as key-value pairs.
     * Guaranteed database-driven with no hardcoded fallback strings.
     *
     * @return array<string, string>
     */
    public function getAll(): array
    {
        return Cache::remember(self::CACHE_KEY, self::CACHE_TTL, function () {
            return SiteSetting::query()
                ->pluck('value', 'key')
                ->toArray();
        });
    }

    /**
     * Get a specific setting value or a neutral null/default.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->getAll();

        return $all[$key] ?? $default;
    }

    /**
     * Update or create multiple settings and invalidate cache.
     *
     * @param array<string, mixed> $settings
     */
    public function updateMany(array $settings, ?int $userId = null): void
    {
        foreach ($settings as $key => $value) {
            SiteSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $value !== null ? (string) $value : '', 'group' => 'business']
            );
        }

        $this->clearCache();

        ActivityLog::log('update_business_settings', null, ['updated_keys' => array_keys($settings)], $userId);
    }

    /**
     * Invalidate cached business settings.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}

