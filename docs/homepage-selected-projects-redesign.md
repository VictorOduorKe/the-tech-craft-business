# Homepage Selected Projects – UI/UX Improvement & Card Redesign

**Project:** TheTechCraft Business Platform  
**Module:** Homepage Selected Projects Showcase (`#projects`)  
**Framework:** Laravel 12.x / PHP 8.2+ / Vanilla CSS  
**Date:** November 2026  
**Document Version:** 1.0.0  

---

## 1. Overview & Objective

The selected projects section on the homepage was redesigned to replace oversized desktop presentation with compact, modern, appropriately sized project cards. 

Previously, the project cards lacked responsive CSS grid constraints, causing each card on desktop to stretch across the full 1200px container width with enormous 16:9 media heights (~675px tall per card) and excessive vertical scroll depth.

The redesigned presentation delivers:
- Compact 3-column layout on standard and large desktop viewports.
- Responsive 2-column layout on tablet devices.
- Seamless single-column stacking on mobile devices.
- Consistent image aspect ratio (`16:9`) with flush-top media framing.
- Line-clamped summaries and flex-aligned card footers ensuring uniform card heights.
- Smooth hover elevation, image scaling, and accessible keyboard focus states.

---

## 2. Files Modified

| File | Type | Changes |
|---|---|---|
| [`resources/views/pages/home.blade.php`](file:///home/alpha/projects/the-tech-craft-business/resources/views/pages/home.blade.php) | Blade View | Updated `#projects` section markup with semantic `.content-section--projects`, `.section-header-block`, accessible link markup, `<x-project-image>` integration with responsive sizes, title links, capped tag cloud (`array_slice`), and `.project-card__footer`. |
| [`resources/views/pages/solution-detail.blade.php`](file:///home/alpha/projects/the-tech-craft-business/resources/views/pages/solution-detail.blade.php) | Blade View | Updated `.related-block` project cards to align with `.project-card__footer` and title link structure. |
| [`public/styles.css`](file:///home/alpha/projects/the-tech-craft-business/public/styles.css) | Stylesheet | Added comprehensive styles for `.content-section--projects`, `.section-header-block`, `.view-all-link`, `.project-grid`, `.project-card`, `.project-card__media`, `.project-card__content`, `.project-industry`, `.project-title`, `.project-summary`, `.project-card__footer`, `.card-link`, responsive breakpoints, and `prefers-reduced-motion`. |
| [`public/styles.min.css`](file:///home/alpha/projects/the-tech-craft-business/public/styles.min.css) | Minified CSS | Recompiled and cache-busted minified production stylesheet. |
| [`docs/homepage-selected-projects-redesign.md`](file:///home/alpha/projects/the-tech-craft-business/docs/homepage-selected-projects-redesign.md) | Documentation | Technical implementation, responsive metrics, and verification documentation. |

---

## 3. Layout Changes & Grid Architecture

### 3.1 Container & Card Proportions
- **Container:** Maintained `.section-inner` constraint (`width: min(100%, 1200px); margin: 0 auto;`). Cards never exceed 381px on desktop, preventing horizontal stretching.
- **Section Heading:** `.section-header-block` uses flexbox (`justify-content: space-between; align-items: flex-end; flex-wrap: wrap;`) pairing the kicker and `h2` with a pill-styled `.view-all-link` ("View Portfolio →").
- **Grid Layout:** `.project-grid` uses CSS Grid with `repeat(3, minmax(0, 1fr))` and a balanced `1.75rem` gap.
- **Card Framing:** Flush-top 16:9 image container with subtle border (`1px solid #edf1f7`), crisp border radius (`12px`), clean white background, and balanced internal padding (`1.25rem 1.35rem 1.35rem`).

### 3.2 Typography & Content Balance
- **Industry Category:** `0.74rem`, uppercase, bold Montserrat in accent orange (`var(--orange)`).
- **Project Title:** `1.15rem`, bold Montserrat in navy primary (`var(--navy-primary)`), clickable with color transition.
- **Project Summary:** `0.9rem`, line-height `1.55`, neutral slate (`#4b5563`), clamped to 2 lines (`-webkit-line-clamp: 2`).
- **Technology Badges:** Capped to the top 3 technologies with light background (`#f1f5f9`), subtle border, and `0.74rem` font size.
- **Card Footer:** Bottom-pinned via `margin-top: auto` with a distinct top border, keeping the "View Case Study →" action consistently aligned across cards.

---

## 4. Responsive Breakpoints

| Viewport | Screen Width | Grid Columns | Card Width | Image Height (16:9) | Behavior |
|---|---|---|---|---|---|
| **Large Desktop** | 1200px – 1920px+ | 3 columns | ~381px | ~214px | Centered container (1200px max); 3 compact cards per row. |
| **Standard Desktop** | 992px – 1199px | 3 columns | ~277px – 340px | ~156px – 191px | 3 columns side-by-side; fits standard laptops (1024px, 1366px). |
| **Tablet** | 640px – 991px | 2 columns | ~318px – 440px | ~179px – 248px | 2 columns; balanced proportions for iPad/tablets (768px, 820px). |
| **Mobile** | 320px – 639px | 1 column | 100% (~280px – 430px) | ~158px – 242px | Single column stack; header flex switches to vertical. Zero horizontal overflow. |

---

## 5. Components Reused & Preserved

- **`<x-project-image>`:** Reused existing component (`resources/views/components/project-image.blade.php`), passing:
  - `sizes="(max-width: 640px) 100vw, (max-width: 991px) 50vw, 380px"`
  - `width="800"` and `height="450"` (explicit dimensions preventing Cumulative Layout Shift)
  - `loading="lazy"` (below-the-fold image delivery)
  - Accessible `alt` text and WebP `<picture>` variant delivery.
- **Database Query:** Untouched in `PublicController::home()`; preserves `Project::with(['images', 'featuredImage'])->where('is_published', true)->orderBy('order_index')->take(3)->get()`.
- **Existing Routes:** Reused `projects.index` and `projects.show`.

---

## 6. Accessibility & Motion

- **Focus Visibility:** Clear 2px outline in accent orange (`outline: 2px solid var(--orange); outline-offset: 2px;`) for keyboard navigation.
- **Card-level Focus:** `:focus-within` applies navy border highlight and outer focus glow.
- **Tabindex Hygiene:** Image link has `tabindex="-1"` to prevent redundant tab stops, while card title and footer "View Case Study" action provide accessible keyboard navigation.
- **Accessible Labels:** Descriptive `aria-label="View [Project Name] case study"` on interactive links.
- **Reduced Motion:** `@media (prefers-reduced-motion: reduce)` disables card elevation transforms, image zoom, and link slide transitions.

---

## 7. Testing & Verification

1. **Headless Chromium Emulation Across 8 Target Viewports:**
   - `320px`: 1 column, zero horizontal overflow (`overflow: false`).
   - `375px`: 1 column, zero horizontal overflow (`overflow: false`).
   - `425px`: 1 column, zero horizontal overflow (`overflow: false`).
   - `768px`: 2 columns (card width: 318px), zero horizontal overflow (`overflow: false`).
   - `1024px`: 3 columns (card width: 277px), zero horizontal overflow (`overflow: false`).
   - `1366px`: 3 columns (card width: 377px), zero horizontal overflow (`overflow: false`).
   - `1440px`: 3 columns (card width: 381px), zero horizontal overflow (`overflow: false`).
   - `1920px`: 3 columns (card width: 381px), zero horizontal overflow (`overflow: false`).
2. **Stress Testing:** Tested with long project titles (12+ words), extensive multi-paragraph summaries, and large technology arrays; verified that `-webkit-line-clamp: 2`, `array_slice`, and flex layouts prevent container blowouts.
3. **Automated Unit Tests:** Full test suite executed with all 11 unit tests passing (39 assertions).
4. **Cache & Compilation:** Cleared compiled views (`php artisan view:clear`) and verified error-free Blade rendering.

---

## 8. Outstanding Issues

None. All constraints, database queries, responsive breakpoints, and accessibility standards have been satisfied.
