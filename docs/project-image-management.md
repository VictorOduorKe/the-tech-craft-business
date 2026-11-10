# Project Image Management & Optimization Guide

**Project:** TheTechCraft Business Platform  
**Module:** Project Image Management, Processing & Responsive Gallery System  
**Framework:** Laravel 12.x / PHP 8.2+  
**Date:** November 2026  
**Document Version:** 1.0.0  

---

## 1. Architectural Overview

The Project Image Management & Optimization system enables administrators to upload and manage multi-image project galleries through the admin dashboard. Uploaded images undergo automated, server-side processing to ensure high visual fidelity, security, metadata cleanliness, and optimal Core Web Vitals (LCP, CLS) across all device viewports.

### Core Architecture Components:
- **`config/project_images.php`:** Centralized limits (10 MB max, formats, dimensions, WebP quality, disk selection).
- **`app/Services/ProjectImageService.php`:** Multi-driver image optimization engine supporting ImageMagick CLI (`magick`/`convert`), PHP GD, and PHP Imagick.
- **`app/Models/ProjectImage.php`:** Dedicated model for project gallery images, supporting responsive `srcset`, automatic storage deletion on model delete, and relationship to `Project`.
- **`app/Models/Project.php`:** Enhanced with `images()` (hasMany), `featuredImage()` (hasOne), and `primary_image` accessor with legacy fallback to `cover_image`.
- **`database/migrations/2026_11_10_000001_create_project_images_table.php`:** Dedicated table schema preserving existing project records without disruptive schema alterations.
- **`app/Http/Controllers/Admin/ProjectImageController.php` & `Admin/ProjectController.php`:** Full lifecycle image upload, replacement, reordering, featured selection, and cascading deletion.
- **`resources/views/components/project-image.blade.php`:** Semantic `<picture>` component delivering responsive WebP variants with `srcset`, `sizes`, explicit dimensions, lazy loading, and accessible alt text.
- **`public/project-images.js`:** Client-side management controller providing live image previews before upload, drag-and-drop dropzone, replacement previews, and deletion controls.

---

## 2. Server & Environment Requirements

### 2.1 Required PHP Extensions & Tools
| Component | Minimum Requirement | Notes |
|---|---|---|
| **PHP Version** | 8.2+ (tested on PHP 8.4) | Standard Laravel requirement. |
| **Fileinfo (`fileinfo`)** | Enabled | Required for reliable server-side MIME type verification. |
| **Image Driver** | One of the following: | Auto-detected by `ProjectImageService`: |
| - *ImageMagick CLI* | ImageMagick 7.x (`/usr/bin/magick` or `convert`) | Default CLI driver, fully supports WebP, `-auto-orient`, and `-strip`. |
| - *PHP GD* | `php-gd` with WebP support | Standard on cPanel and shared hosting environments. |
| - *PHP Imagick* | `php-imagick` extension | High-performance extension when installed on VPS/dedicated servers. |
| **EXIF (`exif`)** | Recommended | Used for camera orientation parsing. |

### 2.2 PHP Configuration (`php.ini`)
Ensure the following upload directives in `php.ini` permit 10 MB uploads:
```ini
upload_max_filesize = 12M
post_max_size = 25M
memory_limit = 256M
max_execution_time = 60
```

---

## 3. Storage Architecture

Project images are stored on Laravel's configured storage disk (`public` disk by default) organized in dedicated per-project directories:

```text
storage/app/public/projects/
└── project-{id}/
    ├── original/             # Unprocessed master files (orig_{random}.{ext})
    ├── thumbnails/           # 400px max width WebP (admin previews, mobile)
    ├── medium/               # 800px max width WebP (project cards, tablets)
    ├── large/                # 1440px max width WebP (project detail hero, desktop)
    └── high-resolution/      # 1920px max width WebP (HiDPI / 4K monitors)
```

Public access is provided via the standard storage symlink:
```bash
php artisan storage:link
```
Generated URLs resolve to `/storage/projects/project-{id}/{variant}/{random}.webp`.

---

## 4. Automatic Image Processing Engine

Every uploaded image is processed through `App\Services\ProjectImageService`:

1. **Format Validation:** Allowed formats are JPEG, JPG, PNG, and WebP. Validates actual binary content via `getimagesize()` and MIME sniffing to prevent script injection.
2. **Size Enforcement:** Maximum file size is strictly capped at 10 MB per image.
3. **Orientation Correction:** Automatic orientation correction via EXIF tags prevents mobile uploads from appearing sideways or inverted.
4. **Proportional Resizing:** Dimensions are resized strictly to fit bounding limits (`400px`, `800px`, `1440px`, `1920px`) while maintaining the original aspect ratio without distortion.
5. **No Upscaling:** If an image is smaller than a variant target width (e.g. 600px wide), the engine preserves its native size and does not upscale.
6. **Metadata Stripping:** All EXIF profiles, GPS coordinates, and camera metadata are stripped from publicly served variants.
7. **Modern WebP Compression:** Variants are encoded to WebP at quality 82, reducing payload sizes by 80–95% compared to raw uploads.
8. **Original Separation:** Original master files are stored separately in `original/` and are never exposed directly to public website visitors.

---

## 5. Responsive Frontend Delivery

### 5.1 Blade Component Usage
Use `<x-project-image>` in any Blade template:

```blade
{{-- In Project Cards (Homepage & Portfolio) --}}
<x-project-image :project="$project"
                 variant="medium"
                 sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 400px"
                 width="800"
                 height="450"
                 class="project-card-img" />

{{-- In Project Detail Hero (Eager LCP Loading) --}}
<x-project-image :project="$project"
                 variant="large"
                 sizes="(max-width: 640px) 100vw, (max-width: 1024px) 100vw, 1200px"
                 width="1440"
                 height="810"
                 class="project-detail-hero-img"
                 loading="eager"
                 fetchpriority="high" />

{{-- In Project Gallery (Individual Image) --}}
<x-project-image :image="$galleryImage"
                 variant="medium"
                 sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 450px"
                 width="800"
                 height="500"
                 class="project-gallery-img" />
```

### 5.2 Generated HTML Output
```html
<picture class="project-picture">
    <source type="image/webp"
            srcset="http://domain.com/storage/projects/project-1/thumbnails/abc.webp 400w,
                    http://domain.com/storage/projects/project-1/medium/abc.webp 800w,
                    http://domain.com/storage/projects/project-1/large/abc.webp 1440w,
                    http://domain.com/storage/projects/project-1/high-resolution/abc.webp 1920w"
            sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 400px">
    <img src="http://domain.com/storage/projects/project-1/medium/abc.webp"
         srcset="http://domain.com/storage/projects/project-1/thumbnails/abc.webp 400w,
                 http://domain.com/storage/projects/project-1/medium/abc.webp 800w,
                 http://domain.com/storage/projects/project-1/large/abc.webp 1440w,
                 http://domain.com/storage/projects/project-1/high-resolution/abc.webp 1920w"
         sizes="(max-width: 640px) 100vw, (max-width: 1024px) 50vw, 400px"
         alt="Cloud architecture schematic"
         class="project-card-img"
         width="800"
         height="450"
         loading="lazy"
         fetchpriority="auto"
         decoding="async">
</picture>
```

---

## 6. Admin Management Capabilities

### 6.1 Creating a Project
1. Navigate to `/admin/projects/create`.
2. Select or drop multiple images into the upload dropzone.
3. Review client-side thumbnails before submission.
4. Add descriptive alt text for accessibility on each preview card.
5. Select the primary featured image using the radio button.
6. Remove any unwanted images before saving.
7. Click **Save Project**; all images are processed, optimized, and saved.

### 6.2 Editing a Project
1. Navigate to `/admin/projects/{project}/edit`.
2. **Current Gallery:**
   - View existing images with preview thumbnails and featured status badges.
   - Update alternative text directly.
   - Adjust sort order numerical values to rearrange gallery sequencing.
   - Select a new featured image via radio toggle.
   - Upload a replacement file for any individual image card.
   - Click **Delete Image** to remove an image from storage and the database.
3. **Add More Images:** Drop new images in the dropzone to append them to the existing project gallery.
4. Click **Update Project** to commit all changes.

---

## 7. Database & API Endpoints

### 7.1 Database Table: `project_images`
| Column | Type | Index | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Primary | Auto-incrementing identifier |
| `project_id` | `BIGINT UNSIGNED` | Foreign | Cascades on project delete |
| `original_path` | `VARCHAR(255)` | | Relative storage path to master file |
| `thumbnail_path` | `VARCHAR(255)` | | 400px WebP variant |
| `medium_path` | `VARCHAR(255)` | | 800px WebP variant |
| `large_path` | `VARCHAR(255)` | | 1440px WebP variant |
| `high_resolution_path` | `VARCHAR(255)` | | 1920px WebP variant |
| `alt_text` | `VARCHAR(255)` | | Accessibility description |
| `sort_order` | `INTEGER` | Index | Display order in gallery (default: 0) |
| `is_featured` | `BOOLEAN` | Index | True for the single primary project cover |
| `created_at` / `updated_at` | `TIMESTAMP` | | Standard Eloquent timestamps |

### 7.2 Administrative Routes
| Method | URI | Route Name | Action |
|---|---|---|---|
| `POST` | `/admin/projects/{project}/images` | `admin.projects.images.store` | Upload additional images |
| `PATCH` | `/admin/projects/{project}/images/{image}` | `admin.projects.images.update` | Update alt text or replace file |
| `DELETE` | `/admin/projects/{project}/images/{image}` | `admin.projects.images.destroy` | Delete individual image and files |
| `POST` | `/admin/projects/{project}/images/{image}/featured` | `admin.projects.images.featured` | Set featured image |
| `POST` | `/admin/projects/{project}/images/reorder` | `admin.projects.images.reorder` | Reorder gallery array |

---

## 8. Troubleshooting & Common Errors

| Issue / Error | Cause | Remediation |
|---|---|---|
| `Image exceeds the maximum allowed size of 10 MB` | Uploaded file size exceeds `max_upload_size_kb` in `config/project_images.php`. | Compress the original image before uploading, or increase `max_upload_size_kb` and `upload_max_filesize` in `php.ini`. |
| `Unsupported image format` | File is not JPEG, JPG, PNG, or WebP. | Convert the file to an approved format. SVG and GIF are prohibited for security and performance. |
| `The uploaded file is not a valid or readable image` | File has a renamed extension (e.g. script renamed to `.jpg`) or is corrupted. | Verify image integrity using an image editor before uploading. |
| `Target class [config] does not exist` | Service invoked outside of Laravel application bootstrap. | The service includes fallback defaults; ensure `app()->bound('config')` is active. |
| Images return `404 Not Found` | Storage symlink missing or pointing to invalid path. | Run `php artisan storage:link` to restore the public storage symlink. |
| EXIF metadata retained in output | Unsupported driver or missing `-strip` directive. | Ensure ImageMagick CLI or PHP GD is active; `ProjectImageService` automatically executes `-strip` or creates fresh clean canvases. |
