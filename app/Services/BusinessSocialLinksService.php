<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\SocialLink;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class BusinessSocialLinksService
{
    public const CACHE_KEY_ACTIVE = 'business_social_links_active';
    public const CACHE_KEY_ALL = 'business_social_links_all';
    public const CACHE_TTL = 86400;

    /**
     * Get active social links ordered by display order.
     *
     * @return Collection<int, SocialLink>
     */
    public function getActive(): Collection
    {
        return Cache::remember(self::CACHE_KEY_ACTIVE, self::CACHE_TTL, function () {
            return SocialLink::query()
                ->active()
                ->ordered()
                ->get();
        });
    }

    /**
     * Get all social links ordered by display order.
     *
     * @return Collection<int, SocialLink>
     */
    public function getAll(): Collection
    {
        return Cache::remember(self::CACHE_KEY_ALL, self::CACHE_TTL, function () {
            return SocialLink::query()
                ->ordered()
                ->get();
        });
    }

    /**
     * Create a new social link.
     */
    public function create(array $data, ?int $userId = null): SocialLink
    {
        $link = SocialLink::create($data);
        $this->clearCache();

        ActivityLog::log('create_social_link', $link, ['platform' => $link->platform, 'url' => $link->url], $userId);

        return $link;
    }

    /**
     * Update an existing social link.
     */
    public function update(SocialLink $link, array $data, ?int $userId = null): SocialLink
    {
        $link->update($data);
        $this->clearCache();

        ActivityLog::log('update_social_link', $link, ['platform' => $link->platform, 'url' => $link->url], $userId);

        return $link;
    }

    /**
     * Delete a social link.
     */
    public function delete(SocialLink $link, ?int $userId = null): void
    {
        $payload = ['platform' => $link->platform, 'url' => $link->url];
        $linkId = $link->id;

        $link->delete();
        $this->clearCache();

        ActivityLog::log('delete_social_link', null, array_merge($payload, ['id' => $linkId]), $userId);
    }

    /**
     * Toggle active status.
     */
    public function toggleActive(SocialLink $link, ?int $userId = null): SocialLink
    {
        return $this->update($link, ['is_active' => !$link->is_active], $userId);
    }

    /**
     * Clear all social link caches.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
        Cache::forget(self::CACHE_KEY_ALL);
    }
}

