@props([
    'icon' => null,
    'class' => '',
    'size' => 24,
    'width' => null,
    'height' => null,
    'alt' => null,
    'ariaLabel' => null,
])

@php
    $managedIcon = null;
    $iconService = app(\App\Services\ManagedIconService::class);

    if ($icon instanceof \App\Models\ManagedIcon) {
        $managedIcon = $icon;
    } elseif ($icon instanceof \App\Models\ManagedLink) {
        $managedIcon = $icon->iconRelation ?? ($icon->icon ? $iconService->find($icon->icon) : null);
        $icon = $managedIcon ?: ($icon->icon ?? 'business');
    } elseif (is_string($icon) && !empty($icon)) {
        $managedIcon = $iconService->find($icon);
    }

    $finalWidth = $width ?? $size ?? 24;
    $finalHeight = $height ?? $size ?? 24;
    $label = $alt ?? $ariaLabel ?? ($managedIcon ? $managedIcon->name : (is_string($icon) ? $icon : 'Icon'));
@endphp

@if ($managedIcon && $managedIcon->isCustomSvg() && !empty($managedIcon->storage_url))
    <img
        src="{{ $managedIcon->storage_url }}"
        alt="{{ $label }}"
        width="{{ $finalWidth }}"
        height="{{ $finalHeight }}"
        {{ $attributes->merge([
            'class' => 'managed-icon ' . $class,
            'style' => "width: {$finalWidth}px; height: {$finalHeight}px; object-fit: contain; flex-shrink: 0; display: inline-block; vertical-align: middle;"
        ]) }}
        loading="lazy"
        decoding="async"
    />
@else
    @php
        $libraryIdentifier = $managedIcon ? ($managedIcon->icon_identifier ?? $managedIcon->slug) : (is_string($icon) && !empty($icon) ? $icon : 'business');
        $inlineStyle = "width: {$finalWidth}px; height: {$finalHeight}px; flex-shrink: 0; display: inline-block; vertical-align: middle;";
    @endphp
    <x-icon
        :name="$libraryIdentifier"
        :class="$class"
        :aria-label="$ariaLabel ?? $alt"
        {{ $attributes->merge(['style' => $inlineStyle]) }}
    />
@endif
