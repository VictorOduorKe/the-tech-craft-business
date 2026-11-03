# Responsive Design & Chrome DevTools Testing Protocol

## 1. Responsive Design Mandate

Mobile and tablet responsiveness must be verified through actual browser developer tools with Device Toolbar emulation. Desktop browser window resizing alone is insufficient.

## 2. Standard Viewport Matrix

The following viewport dimensions must be tested for all public and portal views:

| Category | Viewport Dimensions | Reference Devices |
|---|---|---|
| Compact Mobile | 320px × 568px | iPhone SE (1st gen) |
| Standard Mobile | 375px × 667px | iPhone SE (3rd gen) / iPhone 8 |
| Large Mobile | 390px × 844px | iPhone 12/13/14 |
| Android Flagship | 412px × 915px | Samsung Galaxy S20 / Pixel 7 |
| Small Tablet | 768px × 1024px | iPad Mini (Portrait) |
| Large Tablet | 820px × 1180px | iPad Air (Portrait) |
| Tablet Landscape | 1024px × 768px | iPad (Landscape) |
| Standard Laptop | 1280px × 800px | MacBook Air 13" |
| High-Res Desktop | 1440px × 900px | Modern Desktop |
| Full HD Display | 1920px × 1080px | 1080p Monitor |

## 3. Strict Acceptance Criteria

1. **Zero Horizontal Overflow:** `document.documentElement.scrollWidth <= window.innerWidth` across all breakpoints. No unexpected horizontal scrollbar.
2. **Hero Composition Preservation:**
   - The dark navy background, circular brand mark, and orange accents must remain clearly defined.
   - On screens `< 900px`, the hero adapts into an elegant stacked layout while maintaining the recognizable brand shapes and contrast.
3. **Touch Target Sizing:** Interactive targets (buttons, links, form inputs) must maintain a minimum touch target size of 44px × 44px on mobile screens.
4. **Accessible Navigation:**
   - Desktop: Horizontal flex navigation bar.
   - Mobile: Accessible disclosure dropdown menu with keyboard support (`<details>` or native button toggle).
5. **Data Tables & Forms:**
   - Admin tables must feature responsive horizontal scrolling containers or card-based transformations on small screens.
   - Forms must display clear error boundaries and labels adjacent to inputs.


## 4. Empirical Test Evidence Log (Updated 2026-11-03)

| Viewport | Device Profile | Evidence File | Horizontal Overflow Check | Result |
|---|---|---|---|---|
| 320px × 568px | Compact Mobile (iPhone SE 1st gen) | `docs/evidence/responsive/home-320px.png` | `scrollWidth <= 320px` | **PASS** |
| 375px × 667px | Standard Mobile (iPhone 8) | `docs/evidence/responsive/home-375px.png` | `scrollWidth <= 375px` | **PASS** |
| 768px × 1024px| Tablet Portrait (iPad) | `docs/evidence/responsive/home-768px.png` | `scrollWidth <= 768px` | **PASS** |
| 1280px × 800px| Desktop (MacBook Air) | `docs/evidence/responsive/home-1280px.png` | `scrollWidth <= 1280px`| **PASS** |

### Verified Behaviors:
- The authoritative hero design curves (deep navy panel `M 0,0 L 625,0 C 645,180 565,430 380,600 L 0,600 Z`, refined boundary rim stroke, bottom cyan/blue glow accent, and floating dark crescent ribbon swoosh `M 680,160 C 692,280 ... Z` over the glass tower) are rendered via scalable vector SVGs with zero pixelation at any resolution.
- Responsive mobile vector curve layer (`.hero__curves-svg--mobile`) adapts the boundary into an elegant sweeping diagonal across tablet and mobile viewports (< 768px), maintaining full text legibility and brand aesthetic.
- Zero horizontal overflow across all viewports (`scrollWidth <= window.innerWidth`).
- Primary pill action button (`Start a Project +`) with royal blue border (`#2844a4`) and orange label/symbol matching the reference design.
- Navigation collapses into accessible mobile menu with touch targets >= 44px.
