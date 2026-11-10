@props([
    'image' => null,
    'project' => null,
    'variant' => 'medium', // thumbnail, medium, large, high_resolution
    'sizes' => '(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 800px',
    'class' => 'project-img',
    'loading' => 'lazy',
    'fetchpriority' => 'auto',
    'width' => 800,
    'height' => 450,
    'alt' => null,
])

@php
    $resolvedImage = $image ?? ($project ? $project->primary_image : null);
    $resolvedAlt = $alt ?? ($resolvedImage?->alt_text ?? ($project ? $project->name . ' architectural overview' : 'Project showcase'));
@endphp

@if ($resolvedImage)
    <picture class="project-picture">
        <source type="image/webp"
                srcset="{{ $resolvedImage->srcset }}"
                sizes="{{ $sizes }}">
        <img src="{{ $resolvedImage->{$variant . '_url'} ?? $resolvedImage->medium_url }}"
             srcset="{{ $resolvedImage->srcset }}"
             sizes="{{ $sizes }}"
             alt="{{ $resolvedAlt }}"
             class="{{ $class }}"
             width="{{ $width }}"
             height="{{ $height }}"
             loading="{{ $loading }}"
             fetchpriority="{{ $fetchpriority }}"
             decoding="async">
    </picture>
@elseif ($project && $project->cover_image)
    {{-- Backward compatibility fallback for legacy cover_image string --}}
    <img src="{{ asset($project->cover_image) }}"
         alt="{{ $resolvedAlt }}"
         class="{{ $class }}"
         width="{{ $width }}"
         height="{{ $height }}"
         loading="{{ $loading }}"
         fetchpriority="{{ $fetchpriority }}"
         decoding="async">
@else
    {{-- Fallback placeholder --}}
    <div class="project-img-placeholder {{ $class }}" aria-hidden="true">
        <span class="placeholder-icon">📐</span>
        <span class="placeholder-title">{{ $project->name ?? 'TheTechCraft Project' }}</span>
    </div>
@endif
