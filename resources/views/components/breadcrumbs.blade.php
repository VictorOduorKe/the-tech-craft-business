@props(['items' => []])

@if (!empty($items))
  <nav aria-label="Breadcrumb" class="admin-breadcrumbs">
    <ol class="admin-breadcrumbs__list">
      @foreach ($items as $index => $item)
        @php
          $isLast = $loop->last;
          $label = is_array($item) ? ($item['label'] ?? '') : (string) $item;
          $url = is_array($item) ? ($item['url'] ?? null) : null;
        @endphp
        <li class="admin-breadcrumbs__item {{ $isLast ? 'admin-breadcrumbs__item--current' : '' }}">
          @if (!$isLast && $url)
            <a href="{{ $url }}" class="admin-breadcrumbs__link">{{ $label }}</a>
            <span class="admin-breadcrumbs__separator" aria-hidden="true">&rsaquo;</span>
          @else
            <span class="admin-breadcrumbs__current" aria-current="page">{{ $label }}</span>
          @endif
        </li>
      @endforeach
    </ol>
  </nav>
@endif
