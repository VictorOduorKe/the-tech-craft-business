@props([
    'category' => null,
    'links' => null,
    'layout' => 'list', // 'list', 'inline', 'grid'
    'itemClass' => '',
    'showIcon' => true,
    'showLabel' => true,
    'iconClass' => 'link-icon',
])

@php
    $linkCollection = $links;
    if ($linkCollection === null) {
        $linkCollection = app(\App\Services\ManagedLinkService::class)->getActive($category);
    }
@endphp

@if ($linkCollection && $linkCollection->isNotEmpty())
    @if ($layout === 'list')
        <ul {{ $attributes->merge(['class' => 'managed-link-list']) }}>
            @foreach ($linkCollection as $item)
                <li class="managed-link-item">
                    <x-managed-link :link="$item" :show-icon="$showIcon" :show-label="$showLabel" :icon-class="$iconClass" class="{{ $itemClass }}" />
                </li>
            @endforeach
        </ul>
    @else
        <div {{ $attributes->merge(['class' => 'managed-link-group managed-link-group--' . $layout]) }}>
            @foreach ($linkCollection as $item)
                <x-managed-link :link="$item" :show-icon="$showIcon" :show-label="$showLabel" :icon-class="$iconClass" class="{{ $itemClass }}" />
            @endforeach
        </div>
    @endif
@endif
