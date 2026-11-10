@if (!empty($isCustomSvg) && !empty($customSvgUrl))
  <img
    src="{{ $customSvgUrl }}"
    alt="{{ $ariaLabel ?? $alt ?? $name }}"
    width="24"
    height="24"
    class="managed-icon ui-icon {{ $class }}"
    style="object-fit: contain; width: 24px; height: 24px; display: inline-block; vertical-align: middle;"
    loading="lazy"
    decoding="async"
    @if (!$ariaLabel && !$alt) aria-hidden="true" @endif
  />
@else
  <svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 24 24"
    fill="currentColor"
    class="ui-icon {{ $class }}"
    @if ($ariaLabel)
      aria-label="{{ $ariaLabel }}"
      role="img"
    @else
      aria-hidden="true"
      focusable="false"
    @endif
  >
    {!! $path !!}
  </svg>
@endif
