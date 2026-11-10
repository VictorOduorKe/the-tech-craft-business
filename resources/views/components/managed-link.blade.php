@props([
    'link',
    'showIcon' => true,
    'showLabel' => true,
    'iconClass' => 'link-icon',
    'title' => null,
])

@php
    if (is_string($link)) {
        $link = app(\App\Services\ManagedLinkService::class)->getBySlug($link);
    }
@endphp

@if ($link && $link->is_active)
    @php
        $target = $link->open_in_new_tab ? '_blank' : '_self';
        $rel = ($link->open_in_new_tab || $link->isExternal()) ? 'noopener noreferrer' : null;
        $label = $link->label;
        $linkTitle = $title ?? ($link->description ?: $label);
    @endphp
    <a href="{{ $link->safe_url }}"
       @if ($target === '_blank') target="_blank" @endif
       @if ($rel) rel="{{ $rel }}" @endif
       @if ($linkTitle) title="{{ $linkTitle }}" @endif
       {{ $attributes->merge(['class' => 'managed-link']) }}>
        @if ($showIcon && (!empty($link->icon) || !empty($link->icon_id)))
            <x-managed-icon :icon="$link->iconRelation ?? $link->icon" class="{{ $iconClass }}" />
        @endif
        @if ($slot->isNotEmpty())
            {{ $slot }}
        @elseif ($showLabel)
            <span>{{ $label }}</span>
        @endif
    </a>
@endif
