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
