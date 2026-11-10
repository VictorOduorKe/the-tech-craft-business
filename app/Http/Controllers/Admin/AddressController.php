<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessAddress;
use App\Services\BusinessAddressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddressController extends Controller
{
    public function __construct(
        protected BusinessAddressService $addressService
    ) {}

    public function index(): View
    {
        $addresses = $this->addressService->getAll();

        return view('admin.settings.addresses', compact('addresses'));
    }

    public function edit(BusinessAddress $address): View
    {
        return view('admin.settings.addresses.edit', compact('address'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'address_label' => ['required', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'county' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'map_url' => ['nullable', 'url', 'starts_with:https://', 'max:500'],
            'is_primary' => ['boolean'],
            'is_active' => ['boolean'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data = array_merge($validated, [
            'is_primary' => $request->boolean('is_primary'),
            'is_active' => $request->boolean('is_active', true),
            'display_order' => $validated['display_order'] ?? 0,
        ]);

        $address = $this->addressService->create($data, auth()->id());

        return redirect()->route('admin.settings.addresses')
            ->with('status', "Address '{$address->address_label}' created successfully!");
    }

    public function update(Request $request, BusinessAddress $address): RedirectResponse
    {
        $validated = $request->validate([
            'address_label' => ['required', 'string', 'max:100'],
            'address_line' => ['required', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:100'],
            'county' => ['nullable', 'string', 'max:100'],
            'country' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'map_url' => ['nullable', 'url', 'starts_with:https://', 'max:500'],
            'is_primary' => ['boolean'],
            'is_active' => ['boolean'],
            'display_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $data = array_merge($validated, [
            'is_primary' => $request->boolean('is_primary'),
            'is_active' => $request->boolean('is_active', true),
            'display_order' => $validated['display_order'] ?? 0,
        ]);

        $this->addressService->update($address, $data, auth()->id());

        return redirect()->route('admin.settings.addresses')
            ->with('status', "Address '{$address->address_label}' updated successfully!");
    }

    public function destroy(BusinessAddress $address): RedirectResponse
    {
        $label = $address->address_label;
        $this->addressService->delete($address, auth()->id());

        return redirect()->route('admin.settings.addresses')
            ->with('status', "Address '{$label}' removed successfully.");
    }

    public function setPrimary(BusinessAddress $address): RedirectResponse
    {
        $this->addressService->setPrimary($address, auth()->id());

        return redirect()->route('admin.settings.addresses')
            ->with('status', "Address '{$address->address_label}' set as primary headquarters.");
    }

    public function toggleActive(BusinessAddress $address): RedirectResponse
    {
        $updated = $this->addressService->toggleActive($address, auth()->id());
        $statusText = $updated->is_active ? 'activated' : 'deactivated';

        return redirect()->route('admin.settings.addresses')
            ->with('status', "Address '{$address->address_label}' {$statusText}.");
    }
}

