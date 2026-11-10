@props([
  'name' => 'icon',
  'value' => null,
  'icons' => collect(),
  'label' => 'Associated Icon',
  'help' => 'Select an active managed icon or register a new one.',
])

@php
  $currentValue = old($name, $value);
  $selectedIcon = $icons->first(function ($i) use ($currentValue) {
      return $i->slug === $currentValue || $i->icon_identifier === $currentValue || (string) $i->id === (string) $currentValue;
  });

  $iconSvgMap = [];
  foreach ($icons as $i) {
      $iconSvgMap[$i->slug] = [
          'name' => $i->name,
          'category' => $i->category,
          'source' => $i->source_type,
          'svg' => $i->renderable_inner_svg,
          'url' => $i->storage_url,
      ];
  }
@endphp

<div class="icon-picker-component" id="icon-picker-{{ $name }}" style="margin-bottom: 0;">
  @if ($label)
    <label class="form-label" style="display: flex; justify-content: space-between; align-items: center;">
      <span>{{ $label }}</span>
      <a href="{{ route('admin.icons.create') }}" target="_blank" style="font-size: 0.8rem; color: #2563eb; text-decoration: none; font-weight: 600; display: inline-flex; align-items: center; gap: 0.25rem;">
        <span>Register New Icon &rarr;</span>
      </a>
    </label>
  @endif

  <input type="hidden" name="{{ $name }}" id="{{ $name }}" value="{{ $selectedIcon ? $selectedIcon->slug : $currentValue }}" />

  {{-- Selected Icon Display Box / Trigger --}}
  <div style="display: flex; align-items: center; gap: 0.75rem; padding: 0.5rem 0.75rem; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px;">
    <div id="icon-picker-preview-box" style="width: 36px; height: 36px; border-radius: 6px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; flex-shrink: 0; border: 1px solid #e2e8f0; color: var(--navy-primary); overflow: hidden;">
      @if ($selectedIcon)
        <x-managed-icon :icon="$selectedIcon" size="20" />
      @else
        <svg viewBox="0 0 24 24" style="width: 18px; height: 18px; fill: #94a3b8;" aria-hidden="true">
          <path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/>
        </svg>
      @endif
    </div>

    <div style="flex: 1; min-width: 0;">
      <div id="icon-picker-name" style="font-weight: 600; font-size: 0.9rem; color: #1e293b; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;">
        {{ $selectedIcon ? $selectedIcon->name : ($currentValue ? $currentValue : 'No icon selected') }}
      </div>
      <div id="icon-picker-meta" style="font-size: 0.75rem; color: #64748b;">
        {{ $selectedIcon ? ucfirst($selectedIcon->category) . ' (' . $selectedIcon->source_label . ')' : 'Click browse to select an icon' }}
      </div>
    </div>

    <button type="button" id="icon-picker-toggle-btn" class="secondary-button" style="padding: 0.35rem 0.75rem; font-size: 0.82rem; white-space: nowrap;">
      Browse Icons
    </button>

    <button type="button" id="icon-picker-clear-btn" class="secondary-button" style="padding: 0.35rem 0.55rem; font-size: 0.82rem; color: #dc2626; border-color: #fca5a5; display: {{ $selectedIcon || $currentValue ? 'inline-flex' : 'none' }};" title="Clear selected icon">
      &times;
    </button>
  </div>

  @if ($help)
    <span class="form-help" style="margin-top: 0.35rem; display: block;">{{ $help }}</span>
  @endif

  {{-- Collapsible Modal / Drawer for Icon Picker --}}
  <div id="icon-picker-dropdown" style="display: none; margin-top: 0.75rem; background: #ffffff; border: 1.5px solid #cbd5e1; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); padding: 1rem;">
    {{-- Search & Category Filter --}}
    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap; margin-bottom: 0.75rem;">
      <input type="text" id="icon-picker-search" class="form-input" placeholder="Search icons by name or tag..." style="flex: 1; min-width: 180px; padding: 0.45rem 0.75rem; font-size: 0.85rem;" />
      <select id="icon-picker-cat-filter" class="form-input" style="width: auto; padding: 0.45rem 0.75rem; font-size: 0.85rem;">
        <option value="all">All Categories ({{ $icons->count() }})</option>
        @php
          $cats = $icons->pluck('category')->unique()->sort();
        @endphp
        @foreach ($cats as $cat)
          <option value="{{ $cat }}">{{ ucfirst($cat) }}</option>
        @endforeach
      </select>
    </div>

    {{-- Grid of icons --}}
    <div id="icon-picker-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(64px, 1fr)); gap: 0.5rem; max-height: 240px; overflow-y: auto; padding: 0.25rem;">
      @foreach ($icons as $iconItem)
        <button type="button"
                class="icon-grid-item {{ ($selectedIcon && $selectedIcon->id === $iconItem->id) ? 'selected' : '' }}"
                data-slug="{{ $iconItem->slug }}"
                data-name="{{ $iconItem->name }}"
                data-category="{{ $iconItem->category }}"
                data-source="{{ $iconItem->source_type }}"
                data-url="{{ $iconItem->storage_url ?? '' }}"
                title="{{ $iconItem->name }} ({{ $iconItem->category }})"
                style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.35rem; padding: 0.5rem 0.25rem; border-radius: 6px; border: 1px solid {{ ($selectedIcon && $selectedIcon->id === $iconItem->id) ? 'var(--navy-primary)' : '#e2e8f0' }}; background: {{ ($selectedIcon && $selectedIcon->id === $iconItem->id) ? '#eff6ff' : '#ffffff' }}; cursor: pointer; transition: all 0.15s ease;"
                onmouseover="this.style.borderColor='var(--navy-primary)'; this.style.background='#f8fafc';"
                onmouseout="if(!this.classList.contains('selected')) { this.style.borderColor='#e2e8f0'; this.style.background='#ffffff'; } else { this.style.borderColor='var(--navy-primary)'; this.style.background='#eff6ff'; }">
          @if ($iconItem->isCustomSvg() && !empty($iconItem->storage_url))
            <img src="{{ $iconItem->storage_url }}" alt="{{ $iconItem->name }}" style="width: 22px; height: 22px; object-fit: contain; pointer-events: none;" />
          @else
            <svg viewBox="0 0 24 24" style="width: 22px; height: 22px; fill: var(--navy-primary); pointer-events: none;" aria-hidden="true">
              {!! $iconItem->renderable_inner_svg !!}
            </svg>
          @endif
          <span style="font-size: 0.68rem; color: #475569; text-align: center; line-height: 1.1; max-width: 58px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; pointer-events: none;">
            {{ $iconItem->name }}
          </span>
        </button>
      @endforeach
    </div>

    <div id="icon-picker-no-results" style="display: none; padding: 1.5rem; text-align: center; color: #64748b; font-size: 0.85rem;">
      No icons match your search.
      <div style="margin-top: 0.5rem;">
        <a href="{{ route('admin.icons.create') }}" target="_blank" class="primary-button" style="padding: 0.35rem 0.75rem; font-size: 0.8rem; display: inline-flex;">
          Register Custom Icon &rarr;
        </a>
      </div>
    </div>

    <div style="margin-top: 0.75rem; padding-top: 0.5rem; border-top: 1px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center; font-size: 0.78rem; color: #64748b;">
      <span>Showing active icons from database catalogue.</span>
      <button type="button" id="icon-picker-close-btn" class="secondary-button" style="padding: 0.2rem 0.5rem; font-size: 0.75rem;">
        Close Picker
      </button>
    </div>
  </div>
</div>

<script>
(function() {
  const container = document.getElementById('icon-picker-{{ $name }}');
  if (!container) return;

  const hiddenInput = container.querySelector('#{{ $name }}');
  const previewBox = container.querySelector('#icon-picker-preview-box');
  const nameLabel = container.querySelector('#icon-picker-name');
  const metaLabel = container.querySelector('#icon-picker-meta');
  const toggleBtn = container.querySelector('#icon-picker-toggle-btn');
  const clearBtn = container.querySelector('#icon-picker-clear-btn');
  const dropdown = container.querySelector('#icon-picker-dropdown');
  const searchInput = container.querySelector('#icon-picker-search');
  const catFilter = container.querySelector('#icon-picker-cat-filter');
  const grid = container.querySelector('#icon-picker-grid');
  const noResults = container.querySelector('#icon-picker-no-results');
  const closeBtn = container.querySelector('#icon-picker-close-btn');

  const iconsMap = @json($iconSvgMap);

  toggleBtn.addEventListener('click', function() {
    const isVisible = dropdown.style.display !== 'none';
    dropdown.style.display = isVisible ? 'none' : 'block';
    if (!isVisible) {
      searchInput.focus();
    }
  });

  closeBtn.addEventListener('click', function() {
    dropdown.style.display = 'none';
  });

  clearBtn.addEventListener('click', function() {
    hiddenInput.value = '';
    nameLabel.innerText = 'No icon selected';
    metaLabel.innerText = 'Click browse to select an icon';
    previewBox.innerHTML = '<svg viewBox="0 0 24 24" style="width: 18px; height: 18px; fill: #94a3b8;"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>';
    clearBtn.style.display = 'none';

    grid.querySelectorAll('.icon-grid-item').forEach(el => {
      el.classList.remove('selected');
      el.style.borderColor = '#e2e8f0';
      el.style.background = '#ffffff';
    });

    document.dispatchEvent(new CustomEvent('icon-changed', {
      detail: { slug: '', name: '', source: '', url: '', svg: '' }
    }));
  });

  function selectIcon(slug, name, category, source, url) {
    hiddenInput.value = slug;
    nameLabel.innerText = name;
    metaLabel.innerText = category.charAt(0).toUpperCase() + category.slice(1) + ' (' + source + ')';
    clearBtn.style.display = 'inline-flex';

    const iconData = iconsMap[slug] || {};
    const iconUrl = url || iconData.url || '';

    if (source === 'custom_svg' && iconUrl) {
      previewBox.innerHTML = '<img src="' + iconUrl + '" style="width: 20px; height: 20px; object-fit: contain;" alt="' + name + '">';
    } else if (iconData.svg) {
      previewBox.innerHTML = '<svg viewBox="0 0 24 24" style="width: 20px; height: 20px; fill: currentColor;">' + iconData.svg + '</svg>';
    }

    grid.querySelectorAll('.icon-grid-item').forEach(el => {
      if (el.getAttribute('data-slug') === slug) {
        el.classList.add('selected');
        el.style.borderColor = 'var(--navy-primary)';
        el.style.background = '#eff6ff';
      } else {
        el.classList.remove('selected');
        el.style.borderColor = '#e2e8f0';
        el.style.background = '#ffffff';
      }
    });

    dropdown.style.display = 'none';

    document.dispatchEvent(new CustomEvent('icon-changed', {
      detail: {
        slug: slug,
        name: name,
        category: category,
        source: source,
        url: iconUrl,
        svg: iconData.svg || ''
      }
    }));
  }

  grid.addEventListener('click', function(e) {
    const item = e.target.closest('.icon-grid-item');
    if (!item) return;

    const slug = item.getAttribute('data-slug');
    const name = item.getAttribute('data-name');
    const category = item.getAttribute('data-category');
    const source = item.getAttribute('data-source');
    const url = item.getAttribute('data-url');
    selectIcon(slug, name, category, source, url);
  });

  function filterIcons() {
    const query = searchInput.value.toLowerCase().trim();
    const category = catFilter.value;
    let visibleCount = 0;

    grid.querySelectorAll('.icon-grid-item').forEach(el => {
      const elName = (el.getAttribute('data-name') || '').toLowerCase();
      const elSlug = (el.getAttribute('data-slug') || '').toLowerCase();
      const elCat = el.getAttribute('data-category') || '';

      const matchesSearch = !query || elName.includes(query) || elSlug.includes(query);
      const matchesCat = category === 'all' || elCat === category;

      if (matchesSearch && matchesCat) {
        el.style.display = 'flex';
        visibleCount++;
      } else {
        el.style.display = 'none';
      }
    });

    noResults.style.display = visibleCount === 0 ? 'block' : 'none';
  }

  searchInput.addEventListener('input', filterIcons);
  catFilter.addEventListener('change', filterIcons);
})();
</script>
