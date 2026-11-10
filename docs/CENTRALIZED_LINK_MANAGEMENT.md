# Centralized Link Management Module

## 1. Executive Overview

The **Centralized Link Management Module** provides a single, database-driven administrative system for registering, managing, organizing, and rendering links across the entire TheTechCraft Business application.

Previously, website links and social media links were scattered across disparate configuration files, hardcoded Blade templates, and separate administrative settings. This module unifies all website navigation, external references, social channels, and partner links into an organized repository with full CRUD operations, category filtering, search capabilities, interactive live previews, and automated security safeguards.

---

## 2. Database Schema & Architecture

### 2.1 Table Structure: `managed_links`

The dedicated table `managed_links` was created via migration `database/migrations/2026_11_10_000002_create_managed_links_table.php`:

| Column | Type | Attributes | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Primary Key, Auto Increment | Unique record identifier |
| `name` | `VARCHAR(100)` | Not Null | Human-readable administrative link title |
| `slug` | `VARCHAR(120)` | Unique, Not Null | Programmatic identifier (e.g. `social-linkedin`, `nav-solutions`) |
| `url` | `TEXT` | Not Null | Destination URL or root-relative path |
| `category` | `VARCHAR(50)` | Indexed, Default `'custom'` | Category slug (`social`, `website`, `internal`, `contact`, `external`, etc.) |
| `description` | `TEXT` | Nullable | Administrative notes and context |
| `icon` | `VARCHAR(50)` | Nullable | SVG icon identifier from `IconCatalogue` |
| `display_label` | `VARCHAR(120)` | Nullable | Frontend visitor-facing label (falls back to `name` if null) |
| `open_in_new_tab` | `TINYINT(1)` | Default `0` | Controls `target="_blank"` and `rel="noopener noreferrer"` |
| `is_active` | `TINYINT(1)` | Indexed, Default `1` | Visibility toggle; inactive links are hidden from public views |
| `sort_order` | `INT` | Indexed, Default `0` | Sequence number for presentation sorting |
| `created_at` | `TIMESTAMP` | Nullable | Standard Laravel timestamp |
| `updated_at` | `TIMESTAMP` | Nullable | Standard Laravel timestamp |

### 2.2 Database Indexes
- `managed_links_category_is_active_sort_order_index` (`category`, `is_active`, `sort_order`) for rapid category queries.
- `managed_links_is_active_sort_order_index` (`is_active`, `sort_order`) for ordered public fetches.
- `managed_links_slug_unique` (`slug`) for fast programmatic lookups.

---

## 3. Eloquent Model: `App\Models\ManagedLink`

Located at [`app/Models/ManagedLink.php`](file:///home/alpha/projects/the-tech-craft-business/app/Models/ManagedLink.php).

### 3.1 Model Features & Attributes
- **Auto-Slugging:** If no slug is specified during creation, the model automatically creates a URL-safe, unique slug from the link `name`.
- **Casts:**
  - `open_in_new_tab => boolean`
  - `is_active => boolean`
  - `sort_order => integer`
- **Helper Scopes:**
  - `scopeActive(Builder $query)`: Filters for `is_active = true`.
  - `scopeCategory(Builder $query, string|array $category)`: Filters by category string or array of categories.
  - `scopeOrdered(Builder $query)`: Sorts by `sort_order ASC, id ASC`.
  - `scopeSearch(Builder $query, ?string $term)`: Full search across `name`, `display_label`, `url`, `description`, and `category`.
- **Computed Accessors & Security Helpers:**
  - `safe_url`: Enforces safe protocols; if an attacker inputs `javascript:`, `data:`, or `vbscript:`, it neutralizes the destination to `#unsafe-link-blocked`.
  - `label`: Returns `display_label` if populated, falling back to `name`.
  - `target`: Returns `'_blank'` when `open_in_new_tab` is true, otherwise `'_self'`.
  - `rel`: Returns `'noopener noreferrer'` when `open_in_new_tab` is true or if the URL points to an external site.
  - `isExternal()`: Returns true if the URL begins with `http://`, `https://`, or `//`.
  - `isInternal()`: Returns true if the URL is a local root-relative path (e.g. `/solutions`).

---

## 4. Administrative Routes & Controllers

### 4.1 Route Declarations (`routes/web.php`)
All administrative link routes are protected under the `['auth', 'active', 'role:super_admin,admin']` middleware group:

```php
Route::resource('links', AdminManagedLinkController::class)->except(['show']);
Route::post('/links/{link}/toggle', [AdminManagedLinkController::class, 'toggle'])->name('links.toggle');
Route::post('/links/reorder', [AdminManagedLinkController::class, 'reorder'])->name('links.reorder');
```

| HTTP Method | URI | Route Name | Action | Description |
|---|---|---|---|---|
| `GET` | `/admin/links` | `admin.links.index` | `ManagedLinkController@index` | Searchable, filterable list of all links with stats |
| `GET` | `/admin/links/create` | `admin.links.create` | `ManagedLinkController@create` | Form to register a new link with live preview |
| `POST` | `/admin/links` | `admin.links.store` | `ManagedLinkController@store` | Validate and insert new managed link |
| `GET` | `/admin/links/{link}/edit` | `admin.links.edit` | `ManagedLinkController@edit` | Edit form with live preview |
| `PUT` | `/admin/links/{link}` | `admin.links.update` | `ManagedLinkController@update` | Validate and update existing link |
| `DELETE` | `/admin/links/{link}` | `admin.links.destroy` | `ManagedLinkController@destroy` | Permanently delete link |
| `POST` | `/admin/links/{link}/toggle` | `admin.links.toggle` | `ManagedLinkController@toggle` | 1-click active/inactive toggle |
| `POST` | `/admin/links/reorder` | `admin.links.reorder` | `ManagedLinkController@reorder` | Bulk sort order update |

---

## 5. Security & Safe URL Validation

### 5.1 Permitted URL Schemes
The application strictly enforces safe URL schemes:
1. `https://` (Preferred external secure link)
2. `http://` (External HTTP link)
3. `mailto:` (Direct email inquiry links)
4. `tel:` (Direct phone calling links)
5. `/path` (Internal root-relative application routes)

### 5.2 Dangerous Schemes Blocked
The validator and model accessor explicitly reject and neutralize dangerous schemes:
- `javascript:...` (Cross-site scripting vectors)
- `data:text/html,...` (Inline script execution vectors)
- `vbscript:...` (VBScript vectors)
- `file:///...` (Local file inclusion probes)

### 5.3 Tab Nabbing Protection
All links opening in a new tab (`open_in_new_tab = true` or external) automatically receive `rel="noopener noreferrer"`.

---

## 6. Service Layer & Caching: `ManagedLinkService`

Located at [`app/Services/ManagedLinkService.php`](file:///home/alpha/projects/the-tech-craft-business/app/Services/ManagedLinkService.php).

### 6.1 Methods
- `getActive(string|array|null $category = null): Collection`: Retrieves active, ordered links cached in memory/store.
- `getSocialLinks(): Collection`: Shortcut to retrieve active links where `category = 'social'`.
- `getBySlug(string $slug): ?ManagedLink`: Programmatic resolution by slug.
- `getAll(array $filters = []): Collection`: Dynamic administrative filtering by search query `q`, `category`, and `status`.
- `create(array $data, ?int $userId = null): ManagedLink`: Creates link, invalidates cache, logs activity.
- `update(ManagedLink $link, array $data, ?int $userId = null): ManagedLink`: Updates link, invalidates cache, logs activity.
- `delete(ManagedLink $link, ?int $userId = null): bool`: Deletes link, invalidates cache, logs activity.
- `toggleActive(ManagedLink $link, ?int $userId = null): ManagedLink`: Flips active flag.

---

## 7. Frontend Integration & Reusable Components

### 7.1 View Composer Integration
In [`app/Providers/AppServiceProvider.php`](file:///home/alpha/projects/the-tech-craft-business/app/Providers/AppServiceProvider.php), all views under `layouts.*` and `pages.*` automatically receive:
- `$managedLinks`: Collection of all active managed links.
- `$managedSocialLinks`: Collection of active social media links.
- `$businessSocialLinks`: Centralized social links with fallback to legacy `SocialLink` records.

### 7.2 Reusable Blade Components

#### Single Link Component: `<x-managed-link>`
```blade
<x-managed-link link="nav-solutions" class="primary-button" />
<x-managed-link :link="$link" :show-icon="true" :show-label="true" />
```

#### Link Group Component: `<x-managed-link-group>`
```blade
{{-- Render list of all social links --}}
<x-managed-link-group category="social" layout="inline" />

{{-- Render footer navigation list --}}
<x-managed-link-group category="website" layout="list" />
```

---

## 8. Existing Data Migration Strategy

1. **Automatic Migration:**
   The migration `2026_11_10_000002_create_managed_links_table.php` automatically queries any existing records from `social_links` and imports them into `managed_links` with `category = 'social'`, preserving all URLs, platform names, labels, and sort orders.
2. **Dedicated Seeder:**
   `Database\Seeders\ManagedLinkSeeder` seeds standard website, portfolio, partnerships, and contact links idempotently using `firstOrCreate` on `slug`.
3. **Backward Compatibility:**
   Legacy `SocialLink` models and the `admin.settings.social` route remain fully operational with a clear informational banner pointing administrators to the centralized **Link Management** dashboard.

---

## 9. Verification & Automated Testing Matrix

### 9.1 Unit Test Suite (`tests/Unit/ManagedLinkServiceTest.php`)
- `test_is_valid_safe_url_accepts_valid_protocols`: PASS
- `test_is_valid_safe_url_rejects_malicious_protocols`: PASS
- `test_model_safe_url_accessor_neutralizes_malicious_content`: PASS
- `test_model_target_and_rel_attributes_for_new_tab`: PASS
- `test_model_auto_generates_unique_slug_from_name`: PASS
- `test_scopes_filter_active_category_and_ordered`: PASS
- `test_scope_search_matches_query_terms`: PASS
- `test_service_crud_and_cache_management`: PASS

### 9.2 Feature Test Suite (`tests/Feature/Admin/ManagedLinkTest.php`)
- `test_guests_and_collaborators_are_forbidden`: PASS
- `test_admin_can_view_links_index`: PASS
- `test_admin_can_search_and_filter_links`: PASS
- `test_admin_can_create_a_valid_managed_link`: PASS
- `test_validation_rejects_missing_required_fields`: PASS
- `test_validation_rejects_malicious_url_schemes`: PASS
- `test_admin_can_update_existing_link`: PASS
- `test_admin_can_toggle_link_active_status`: PASS
- `test_admin_can_delete_a_link`: PASS
- `test_admin_can_reorder_links_in_bulk`: PASS
- `test_active_links_are_rendered_on_frontend_components`: PASS
