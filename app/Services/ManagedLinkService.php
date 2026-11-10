<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ManagedLink;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class ManagedLinkService
{
    public const CACHE_KEY_ACTIVE = 'managed_links_active';
    public const CACHE_KEY_ALL = 'managed_links_all';
    public const CACHE_TTL = 86400;

    /**
     * Get all active links, optionally filtered by category. Cached for performance.
     *
     * @return Collection<int, ManagedLink>
     */
    public function getActive(string|array|null $category = null): Collection
    {
        $allActive = Cache::remember(self::CACHE_KEY_ACTIVE, self::CACHE_TTL, function () {
            return ManagedLink::query()
                ->active()
                ->ordered()
                ->get();
        });

        if ($category === null) {
            return $allActive;
        }

        $categories = is_array($category)
            ? array_map('strtolower', $category)
            : [strtolower($category)];

        return $allActive->filter(function (ManagedLink $link) use ($categories) {
            return in_array(strtolower($link->category), $categories, true);
        })->values();
    }

    /**
     * Get active social media links.
     *
     * @return Collection<int, ManagedLink>
     */
    public function getSocialLinks(): Collection
    {
        return $this->getActive('social');
    }

    /**
     * Get a link by unique programmatic slug.
     */
    public function getBySlug(string $slug): ?ManagedLink
    {
        return $this->getActive()->firstWhere('slug', $slug)
            ?? ManagedLink::where('slug', $slug)->first();
    }

    /**
     * Get all links with optional filtering and search (for administrative table).
     *
     * @param array{q?: ?string, category?: ?string, status?: ?string} $filters
     * @return Collection<int, ManagedLink>
     */
    public function getAll(array $filters = []): Collection
    {
        $query = ManagedLink::query()->ordered();

        if (!empty($filters['q'])) {
            $query->search($filters['q']);
        }

        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $query->category($filters['category']);
        }

        if (isset($filters['status']) && $filters['status'] !== '' && $filters['status'] !== 'all') {
            if ($filters['status'] === 'active') {
                $query->active();
            } elseif ($filters['status'] === 'inactive') {
                $query->where('is_active', false);
            }
        }

        return $query->get();
    }

    /**
     * Get list of all distinct category keys currently in use.
     *
     * @return array<string, string>
     */
    public function getCategories(): array
    {
        $usedCategories = ManagedLink::query()
            ->select('category')
            ->distinct()
            ->pluck('category')
            ->toArray();

        $merged = ManagedLink::CATEGORIES;

        foreach ($usedCategories as $cat) {
            $key = strtolower($cat);
            if (!isset($merged[$key])) {
                $merged[$key] = Str::headline($cat);
            }
        }

        return $merged;
    }

    /**
     * Register a new managed link.
     */
    public function create(array $data, ?int $userId = null): ManagedLink
    {
        $link = ManagedLink::create($data);
        $this->clearCache();

        ActivityLog::log('create_managed_link', $link, [
            'name' => $link->name,
            'url' => $link->url,
            'category' => $link->category,
        ], $userId);

        return $link;
    }

    /**
     * Update an existing managed link.
     */
    public function update(ManagedLink $link, array $data, ?int $userId = null): ManagedLink
    {
        $link->update($data);
        $this->clearCache();

        ActivityLog::log('update_managed_link', $link, [
            'name' => $link->name,
            'url' => $link->url,
            'category' => $link->category,
        ], $userId);

        return $link;
    }

    /**
     * Delete a managed link.
     */
    public function delete(ManagedLink $link, ?int $userId = null): bool
    {
        $payload = [
            'id' => $link->id,
            'name' => $link->name,
            'url' => $link->url,
            'category' => $link->category,
        ];

        $deleted = $link->delete();
        $this->clearCache();

        ActivityLog::log('delete_managed_link', null, $payload, $userId);

        return (bool) $deleted;
    }

    /**
     * Toggle active status.
     */
    public function toggleActive(ManagedLink $link, ?int $userId = null): ManagedLink
    {
        return $this->update($link, ['is_active' => !$link->is_active], $userId);
    }

    /**
     * Update sort orders for multiple links.
     *
     * @param array<int, int> $orderMap Map of link ID => sort_order
     */
    public function updateOrders(array $orderMap, ?int $userId = null): void
    {
        foreach ($orderMap as $id => $order) {
            ManagedLink::where('id', $id)->update(['sort_order' => (int) $order]);
        }

        $this->clearCache();
        ActivityLog::log('reorder_managed_links', null, ['count' => count($orderMap)], $userId);
    }

    /**
     * Validate that a URL uses safe protocols (https, http, mailto, tel, or internal / route).
     */
    public static function isValidSafeUrl(string $url): bool
    {
        $url = trim($url);
        $lower = strtolower($url);

        // Disallow dangerous schemes
        if (Str::startsWith($lower, ['javascript:', 'data:', 'vbscript:', 'file:'])) {
            return false;
        }

        // Allowed schemes
        if (Str::startsWith($lower, ['https://', 'http://', 'mailto:', 'tel:'])) {
            return true;
        }

        // Internal root-relative path (e.g. /solutions, /contact)
        if (Str::startsWith($url, '/') && !Str::startsWith($url, '//')) {
            return true;
        }

        return false;
    }

    /**
     * Clear managed link caches.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
        Cache::forget(self::CACHE_KEY_ALL);
    }
}
