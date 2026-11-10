# Project Management – External Links (GitHub & Live Project)

## 1. Overview & Objective

The Project Management module has been enhanced to support two optional external links for every project:
1. **GitHub Repository URL (`github_url`)**: Direct link to the project's source code repository.
2. **Live Project URL (`live_url`)**: Direct link to the live deployed application, site, or interactive demo.

Administrators can add, update, review, or clear these links when creating or editing projects via the Admin Dashboard. When available, the links are displayed prominently and accessibly on the individual public project detail page, while maintaining the clean, uncluttered presentation of the compact project cards on the homepage and catalog listing.

---

## 2. Database Schema & Migration

### 2.1 Database Changes
A dedicated migration was implemented: `database/migrations/2026_11_10_000004_add_project_links_to_projects_table.php`.

The migration adds the following nullable columns to the `projects` table:

| Column | Type | Nullable | Description |
|---|---|---|---|
| `github_url` | `VARCHAR(2048)` | Yes | Optional link to public GitHub repository |
| `live_url` | `VARCHAR(2048)` | Yes | Optional link to live deployed application or demo |

### 2.2 Backward Compatibility
- Existing project records remain completely valid and intact.
- Both columns default to `NULL`.
- Projects without external links function seamlessly without database errors or missing data.
- The `Project` model registers `github_url` and `live_url` in `$fillable` along with helper methods:
  - `hasExternalLinks(): bool`: Returns true if either URL is configured.
  - `hasGithubLink(): bool`: Returns true if `github_url` is non-empty.
  - `hasLiveLink(): bool`: Returns true if `live_url` is non-empty.

---

## 3. Backend Validation & Security Rules

All incoming requests in `ProjectController::store()` and `ProjectController::update()` are strictly validated:

```php
'github_url' => [
    'nullable',
    'string',
    'max:2048',
    'url',
    'regex:/^https:\/\/(www\.)?github\.com\/.+/i',
],
'live_url' => [
    'nullable',
    'string',
    'max:2048',
    'url',
    'regex:/^https?:\/\/.+/i',
],
```

### Security Guarantees
1. **Strict Scheme Enforcement**: Rejects malicious URL schemes such as `javascript:`, `data:`, `vbscript:`, and arbitrary local protocols.
2. **Domain Matching for GitHub**: Verifies that `github_url` points strictly to `https://github.com/...` or `https://www.github.com/...`.
3. **Empty String to NULL Conversion**: Submitting empty inputs clears existing values in the database, enabling administrators to remove previously saved links effortlessly.
4. **HTML Escaping & Blade Binding**: All URLs are rendered via standard Laravel Blade escaping `{{ $project->github_url }}` to prevent attribute injection.
5. **Safe External Navigation**: All frontend links employ `target="_blank"` and `rel="noopener noreferrer"` to prevent tab-nabbing and preserve client privacy.

---

## 4. Admin Project Forms

Both `resources/views/admin/projects/create.blade.php` and `resources/views/admin/projects/edit.blade.php` have been updated with a dedicated form section:

### Form Structure
```html
<div class="form-section-divider">
  <h3 class="form-section-title">Project Links</h3>
  <p class="form-section-subtitle">
    Configure optional public external links for this project. When provided, prominent action buttons will appear on the individual project detail page.
  </p>
</div>

<div class="form-row--2col">
  <div class="form-group">
    <label class="form-label" for="github_url">GitHub Repository URL</label>
    <input type="url" id="github_url" name="github_url" placeholder="https://github.com/username/repository" ... />
    <span class="form-hint">Link to public source code repository on GitHub (optional).</span>
  </div>

  <div class="form-group">
    <label class="form-label" for="live_url">Live Project URL</label>
    <input type="url" id="live_url" name="live_url" placeholder="https://example.com" ... />
    <span class="form-hint">Link to live deployed application, site, or demo (optional).</span>
  </div>
</div>
```

- Structured using `.form-row--2col` to adapt cleanly across screen widths without overlapping adjacent inputs.
- Displays validation feedback inline using `@error('github_url')` and `@error('live_url')`.
- Pre-fills previous inputs on validation failure using `old('github_url')` or existing project data using `old('github_url', $project->github_url)`.

---

## 5. Frontend Presentation & Conditional Logic

### 5.1 Project Detail Page (`pages/project-detail.blade.php`)
External links are rendered in two coordinated positions:
1. **Main Article Action Bar**: Positioned immediately below the featured showcase media before the case study challenge narrative.
2. **Sidebar Metadata Panel**: Positioned inside the `Project Information` card for immediate scanning.

### 5.2 Conditional Display Rules
| GitHub URL | Live URL | Frontend Presentation |
|---|---|---|
| Available | Available | Both **View Live Project** and **View Source Code** buttons displayed |
| Available | Empty | **View Source Code** button displayed; Live button omitted |
| Empty | Available | **View Live Project** button displayed; GitHub button omitted |
| Empty | Empty | Section is completely omitted; no container, no heading, no empty margins |

### 5.3 Button Styling & Interaction
- **View Live Project**: Branded primary orange styling (`.project-link-button--live`) with the `open_in_new` external indicator icon.
- **View Source Code**: Branded dark slate styling (`.project-link-button--github`) with the official `github` vector icon.
- Touch target height: $\ge 44\text{px}$.
- Focus states: High-visibility focus ring (`outline: 3px solid #3b82f6; outline-offset: 3px;`).
- Accessible labels: `aria-label="View live project for {Project Name} (opens in a new tab)"`.

---

## 6. Responsive Viewport Verification

The layout has been validated across all standard device breakpoints:

| Viewport | Device Class | Main Content Action Bar | Sidebar Link Layout |
|:---|:---|:---|:---|
| **320px** | Narrow Mobile | Vertical stack, 100% width buttons | Stacked full-width buttons |
| **375px** | Mobile Portrait | Vertical stack, 100% width buttons | Stacked full-width buttons |
| **425px** | Large Mobile | Vertical stack, 100% width buttons | Stacked full-width buttons |
| **768px** | Tablet Portrait | Horizontal wrap flex row | Stacked sidebar buttons |
| **1024px** | Tablet Landscape | Horizontal flex row (side-by-side) | Stacked sidebar buttons |
| **1366px** | Desktop HD | Horizontal flex row (side-by-side) | Compact sidebar buttons |
| **1440px** | Widescreen | Horizontal flex row (side-by-side) | Compact sidebar buttons |

---

## 7. Automated Test Suite

A comprehensive test suite was implemented in `tests/Feature/Admin/ProjectExternalLinksTest.php`:

1. `test_database_columns_exist_and_are_nullable`: Validates schema columns and model defaults.
2. `test_admin_can_create_project_with_both_links`: Validates storing both GitHub and Live URLs.
3. `test_admin_can_create_project_with_only_github_url`: Validates storing only GitHub URL.
4. `test_admin_can_create_project_with_only_live_url`: Validates storing only Live URL.
5. `test_admin_can_create_project_without_either_url`: Validates creating project without any external URLs.
6. `test_admin_can_edit_and_update_project_links`: Validates modifying existing URLs.
7. `test_admin_can_clear_previously_saved_links`: Validates clearing URLs to `NULL`.
8. `test_validation_rejects_non_github_urls_for_github_field`: Rejects third-party domains in GitHub field.
9. `test_validation_rejects_unsafe_schemes`: Rejects `javascript:` and dangerous payload schemes.
10. `test_frontend_displays_both_links_when_available`: Verifies rendering of both buttons with `target="_blank"` and `rel="noopener noreferrer"`.
11. `test_frontend_displays_only_github_link_when_live_is_empty`: Verifies independent GitHub rendering.
12. `test_frontend_displays_only_live_link_when_github_is_empty`: Verifies independent Live URL rendering.
13. `test_frontend_displays_no_project_links_section_when_both_empty`: Verifies zero DOM clutter when URLs are empty.

---

## 8. Deployment & Migration Instructions

To deploy this enhancement to production or staging:

1. **Run Database Migrations**:
   ```bash
   php artisan migrate --force
   ```
2. **Clear and Rebuild Caches**:
   ```bash
   php artisan view:clear
   php artisan route:clear
   php artisan config:clear
   ```
3. **Verify Asset Minification**:
   Ensure `public/styles.min.css` is updated with `.project-links-section` and `.project-link-button` rules.
