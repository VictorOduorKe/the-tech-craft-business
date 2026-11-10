<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\ManagedIcon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ManagedIconService
{
    public const CACHE_KEY_ACTIVE = 'managed_icons_active';
    public const CACHE_KEY_ALL = 'managed_icons_all';
    public const CACHE_TTL = 86400;

    /**
     * Get all active icons, optionally filtered by category. Cached for performance.
     *
     * @return Collection<int, ManagedIcon>
     */
    public function getActive(string|array|null $category = null): Collection
    {
        $all = Cache::remember(self::CACHE_KEY_ACTIVE, self::CACHE_TTL, function () {
            return ManagedIcon::query()
                ->active()
                ->ordered()
                ->get();
        });

        if ($category === null) {
            return $all;
        }

        $categories = is_array($category)
            ? array_map('strtolower', $category)
            : [strtolower($category)];

        return $all->filter(function (ManagedIcon $icon) use ($categories) {
            return in_array(strtolower($icon->category), $categories, true);
        })->values();
    }

    /**
     * Get all icons with administrative filters (search, category, source_type, status).
     *
     * @param array{q?: ?string, category?: ?string, source?: ?string, status?: ?string} $filters
     * @return Collection<int, ManagedIcon>
     */
    public function getAll(array $filters = []): Collection
    {
        $query = ManagedIcon::query()->ordered();

        if (!empty($filters['q'])) {
            $query->search($filters['q']);
        }

        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $query->category($filters['category']);
        }

        if (!empty($filters['source']) && $filters['source'] !== 'all') {
            $query->source($filters['source']);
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
     * Find an icon by ID or slug.
     */
    public function find(int|string $identifier): ?ManagedIcon
    {
        if (is_numeric($identifier)) {
            return ManagedIcon::find($identifier);
        }

        return ManagedIcon::where('slug', $identifier)
            ->orWhere('icon_identifier', $identifier)
            ->first();
    }

    /**
     * Resolve renderable inner SVG markup by icon identifier (slug, catalogue name, or ID).
     */
    public function getSvgPath(string $identifier): ?string
    {
        // 1. Check in-memory/cached active icons
        $icon = $this->getActive()->first(function (ManagedIcon $i) use ($identifier) {
            return $i->slug === $identifier || $i->icon_identifier === $identifier || (string) $i->id === $identifier;
        });

        if ($icon && $icon->is_active) {
            return $icon->renderable_inner_svg;
        }

        // 2. Fall back to static IconCatalogue
        if (IconCatalogue::isValid($identifier)) {
            return IconCatalogue::getSvgPath($identifier);
        }

        return null;
    }

    /**
     * Register an icon from the built-in library catalogue.
     */
    public function registerLibraryIcon(array $data, ?int $userId = null): ManagedIcon
    {
        $identifier = $data['icon_identifier'] ?? null;
        if (!IconCatalogue::isValid($identifier)) {
            throw new \InvalidArgumentException("The icon identifier '{$identifier}' does not exist in the supported catalogue.");
        }

        $svgContent = IconCatalogue::getSvgPath($identifier);

        $icon = ManagedIcon::create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? null,
            'source_type' => ManagedIcon::SOURCE_LIBRARY,
            'library_name' => $data['library_name'] ?? 'catalogue',
            'icon_identifier' => $identifier,
            'svg_content' => $svgContent,
            'file_path' => null,
            'category' => $data['category'] ?? 'general',
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $this->clearCache();
        ActivityLog::log('create_managed_icon', $icon, ['name' => $icon->name, 'source' => 'library'], $userId);

        return $icon;
    }

    /**
     * Register a custom SVG icon from raw markup or an uploaded file.
     */
    public function registerCustomSvg(
        array $data,
        ?string $rawSvg = null,
        ?UploadedFile $file = null,
        ?int $userId = null
    ): ManagedIcon {
        // Retrieve SVG content from file or text input
        if ($file && $file->isValid()) {
            $rawSvg = file_get_contents($file->getRealPath());
        } elseif (empty($rawSvg) && !empty($data['svg_content'])) {
            $rawSvg = $data['svg_content'];
        }

        if (empty($rawSvg)) {
            throw new \InvalidArgumentException('Please upload an SVG file or provide valid SVG vector markup.');
        }

        // Deep sanitization to eliminate XSS, script execution and external references
        $sanitized = SvgSanitizerService::sanitize($rawSvg);

        $filename = 'icon_' . Str::slug($data['name']) . '_' . Str::random(8) . '.svg';
        $filePath = 'icons/' . $filename;
        Storage::disk('public')->put($filePath, $sanitized['full_svg']);

        $icon = ManagedIcon::create([
            'name' => $data['name'],
            'slug' => $data['slug'] ?? null,
            'source_type' => ManagedIcon::SOURCE_CUSTOM_SVG,
            'library_name' => null,
            'icon_identifier' => null,
            'svg_content' => $sanitized['inner_content'],
            'file_path' => $filePath,
            'category' => $data['category'] ?? 'custom',
            'description' => $data['description'] ?? null,
            'is_active' => $data['is_active'] ?? true,
            'sort_order' => $data['sort_order'] ?? 0,
        ]);

        $this->clearCache();
        ActivityLog::log('create_managed_icon', $icon, ['name' => $icon->name, 'source' => 'custom_svg'], $userId);

        return $icon;
    }

    /**
     * Update an existing managed icon.
     */
    public function update(
        ManagedIcon $icon,
        array $data,
        ?string $rawSvg = null,
        ?UploadedFile $file = null,
        ?int $userId = null
    ): ManagedIcon {
        // If updating custom SVG
        if ($icon->isCustomSvg() && ($file || !empty($rawSvg))) {
            if ($file && $file->isValid()) {
                $rawSvg = file_get_contents($file->getRealPath());
            }

            $sanitized = SvgSanitizerService::sanitize($rawSvg);
            $data['svg_content'] = $sanitized['inner_content'];

            if ($file) {
                // Delete previous file if exists
                if ($icon->file_path && Storage::disk('public')->exists($icon->file_path)) {
                    Storage::disk('public')->delete($icon->file_path);
                }
                $filename = 'icon_' . Str::slug($data['name'] ?? $icon->name) . '_' . Str::random(8) . '.svg';
                $filePath = 'icons/' . $filename;
                Storage::disk('public')->put($filePath, $sanitized['full_svg']);
                $data['file_path'] = $filePath;
            }
        }

        $icon->update($data);
        $this->clearCache();

        ActivityLog::log('update_managed_icon', $icon, ['name' => $icon->name], $userId);

        return $icon;
    }

    /**
     * Delete an unused icon. Prevents deletion if currently in use by any link records.
     *
     * @return array{success: bool, message: string}
     */
    public function delete(ManagedIcon $icon, ?int $userId = null): array
    {
        if ($icon->isInUse()) {
            $count = $icon->usageCount();
            return [
                'success' => false,
                'message' => "Cannot delete icon '{$icon->name}' because it is currently assigned to {$count} website link(s). You may deactivate the icon instead to prevent new assignments without breaking existing links."
            ];
        }

        // Remove uploaded file if applicable
        if ($icon->file_path && Storage::disk('public')->exists($icon->file_path)) {
            Storage::disk('public')->delete($icon->file_path);
        }

        $payload = ['id' => $icon->id, 'name' => $icon->name, 'slug' => $icon->slug];
        $icon->delete();
        $this->clearCache();

        ActivityLog::log('delete_managed_icon', null, $payload, $userId);

        return [
            'success' => true,
            'message' => "Icon '{$payload['name']}' has been permanently deleted."
        ];
    }

    /**
     * Toggle active visibility of an icon.
     */
    public function toggleActive(ManagedIcon $icon, ?int $userId = null): ManagedIcon
    {
        return $this->update($icon, ['is_active' => !$icon->is_active], null, null, $userId);
    }

    /**
     * Get all categories.
     *
     * @return array<string, string>
     */
    public function getCategories(): array
    {
        $used = ManagedIcon::query()->select('category')->distinct()->pluck('category')->toArray();
        $categories = ManagedIcon::CATEGORIES;

        foreach ($used as $cat) {
            $key = strtolower($cat);
            if (!isset($categories[$key])) {
                $categories[$key] = Str::headline($cat);
            }
        }

        return $categories;
    }

    /**
     * Clear caches.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
        Cache::forget(self::CACHE_KEY_ALL);
    }
}
