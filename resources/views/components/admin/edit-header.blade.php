@props([
  'title',
  'subtitle' => null,
  'breadcrumbs' => [],
  'backUrl' => null,
  'backLabel' => 'Cancel & Return',
])

<div class="edit-page-header">
  <div class="edit-page-header__main">
    @if (!empty($breadcrumbs))
      <x-breadcrumbs :items="$breadcrumbs" />
    @endif
    <h1 class="page-heading edit-page-header__title">{{ $title }}</h1>
    @if ($subtitle)
      <p class="page-subheading edit-page-header__subtitle">{{ $subtitle }}</p>
    @endif
  </div>

  <div class="edit-page-header__actions">
    {{ $slot }}
    @if ($backUrl)
      <a href="{{ $backUrl }}" class="secondary-button edit-page-header__back-btn">
        <x-icon name="arrow_back" class="btn-icon" />
        <span>{{ $backLabel }}</span>
      </a>
    @endif
  </div>
</div>
