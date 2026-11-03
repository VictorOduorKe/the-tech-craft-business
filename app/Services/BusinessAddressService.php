<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\BusinessAddress;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class BusinessAddressService
{
    public const CACHE_KEY_ACTIVE = 'business_addresses_active';
    public const CACHE_KEY_PRIMARY = 'business_address_primary';
    public const CACHE_KEY_ALL = 'business_addresses_all';
    public const CACHE_TTL = 86400;

    /**
     * Get all active business addresses ordered by display order.
     *
     * @return Collection<int, BusinessAddress>
     */
    public function getActive(): Collection
    {
        return Cache::remember(self::CACHE_KEY_ACTIVE, self::CACHE_TTL, function () {
            return BusinessAddress::query()
                ->active()
                ->ordered()
                ->get();
        });
    }

    /**
     * Get primary business address (or first active one if none marked primary).
     */
    public function getPrimary(): ?BusinessAddress
    {
        return Cache::remember(self::CACHE_KEY_PRIMARY, self::CACHE_TTL, function () {
            return BusinessAddress::query()
                ->active()
                ->primary()
                ->first()
                ?? BusinessAddress::query()->active()->ordered()->first();
        });
    }

    /**
     * Get all addresses (for admin management).
     *
     * @return Collection<int, BusinessAddress>
     */
    public function getAll(): Collection
    {
        return Cache::remember(self::CACHE_KEY_ALL, self::CACHE_TTL, function () {
            return BusinessAddress::query()
                ->ordered()
                ->get();
        });
    }

    /**
     * Create a new address.
     */
    public function create(array $data, ?int $userId = null): BusinessAddress
    {
        if (!empty($data['is_primary'])) {
            BusinessAddress::query()->where('is_primary', true)->update(['is_primary' => false]);
        }

        $address = BusinessAddress::create($data);
        $this->clearCache();

        ActivityLog::log('create_business_address', $address, ['label' => $address->address_label, 'city' => $address->city], $userId);

        return $address;
    }

    /**
     * Update an address.
     */
    public function update(BusinessAddress $address, array $data, ?int $userId = null): BusinessAddress
    {
        if (!empty($data['is_primary'])) {
            BusinessAddress::query()
                ->where('id', '!=', $address->id)
                ->where('is_primary', true)
                ->update(['is_primary' => false]);
        }

        $address->update($data);
        $this->clearCache();

        ActivityLog::log('update_business_address', $address, ['label' => $address->address_label, 'city' => $address->city], $userId);

        return $address;
    }

    /**
     * Set an address as primary.
     */
    public function setPrimary(BusinessAddress $address, ?int $userId = null): BusinessAddress
    {
        BusinessAddress::query()
            ->where('id', '!=', $address->id)
            ->where('is_primary', true)
            ->update(['is_primary' => false]);

        $address->update(['is_primary' => true, 'is_active' => true]);
        $this->clearCache();

        ActivityLog::log('set_primary_business_address', $address, ['label' => $address->address_label], $userId);

        return $address;
    }

    /**
     * Toggle active state.
     */
    public function toggleActive(BusinessAddress $address, ?int $userId = null): BusinessAddress
    {
        $newActive = !$address->is_active;
        $updates = ['is_active' => $newActive];
        if (!$newActive && $address->is_primary) {
            $updates['is_primary'] = false;
        }

        $address->update($updates);
        $this->clearCache();

        ActivityLog::log('toggle_business_address_status', $address, ['is_active' => $newActive], $userId);

        return $address;
    }

    /**
     * Delete an address.
     */
    public function delete(BusinessAddress $address, ?int $userId = null): void
    {
        $payload = ['label' => $address->address_label, 'city' => $address->city];
        $id = $address->id;

        $address->delete();
        $this->clearCache();

        ActivityLog::log('delete_business_address', null, array_merge($payload, ['id' => $id]), $userId);
    }

    /**
     * Clear all address caches.
     */
    public function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY_ACTIVE);
        Cache::forget(self::CACHE_KEY_PRIMARY);
        Cache::forget(self::CACHE_KEY_ALL);
    }
}

