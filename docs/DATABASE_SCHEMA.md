# Database Schema Specification — TheTechCraft Business Platform

## 1. Relational Design Overview

The database is built on **MySQL / MariaDB** using InnoDB storage engines, UTF8mb4 character collation (`utf8mb4_unicode_ci`), explicit foreign key constraints with cascade/null behavior, performance-tuned composite indexes, and soft deletions for auditable business entities.

Configuration is strictly loaded from `secrets/business.env`:
- Runtime / Production Database: `business_db`
- Automated Testing Database: `business_db_test`

## 2. Table Specifications

### 2.1 `business_addresses` (Milestone 15)
Stores normalized physical headquarters and branch office locations with primary designation:
- `id` (BIGINT UNSIGNED, Primary Key)
- `address_label` (VARCHAR(100), required — e.g., 'Headquarters', 'Westlands Branch')
- `address_line` (VARCHAR(255), required — Street address / building)
- `city` (VARCHAR(100), required)
- `county` (VARCHAR(100), nullable)
- `country` (VARCHAR(100), default 'Kenya')
- `postal_code` (VARCHAR(50), nullable)
- `phone` (VARCHAR(50), nullable)
- `email` (VARCHAR(255), nullable)
- `map_url` (TEXT, nullable, HTTPS required)
- `is_primary` (BOOLEAN, default false, indexed — only one primary address permitted)
- `is_active` (BOOLEAN, default true, indexed)
- `display_order` (INTEGER, default 0, indexed)
- `created_at`, `updated_at` (TIMESTAMPS)

### 2.2 `site_settings`
Dynamic key-value configuration for brand, hero, and contact metadata:
- `id` (BIGINT UNSIGNED, Primary Key)
- `key` (VARCHAR(255), unique)
- `value` (TEXT, nullable)
- `group` (VARCHAR(50), indexed — 'business', 'hero', 'seo')
- `created_at`, `updated_at` (TIMESTAMPS)

### 2.3 `social_links`
Official corporate social media and public channels:
- `id` (BIGINT UNSIGNED, Primary Key)
- `platform` (VARCHAR(50), required)
- `url` (VARCHAR(255), required, HTTPS enforced)
- `icon` (VARCHAR(50), required)
- `label` (VARCHAR(100), required)
- `order_index` (INTEGER, default 0, indexed)
- `is_active` (BOOLEAN, default true, indexed)
- `created_at`, `updated_at` (TIMESTAMPS)

### 2.4 Application Core & Security Tables
- `users`: Core authentication with RBAC (`super_admin`, `admin`, `collaborator`, `partner`)
- `activity_logs`: Immutable security audit trail
- `collaboration_settings`: Collaboration availability and capacity thresholds
  - `id` (BIGINT UNSIGNED, Primary Key)
  - `is_open` (BOOLEAN, default false, indexed)
  - `required_collaborators` (UNSIGNED INT, default 5)
  - `closure_reason` (VARCHAR(255), nullable)
  - `closed_at`, `opened_at` (TIMESTAMPS, nullable)
  - `updated_by` (FOREIGN KEY -> users.id, nullOnDelete)
  - `created_at`, `updated_at` (TIMESTAMPS)
- `security_events`: Audited platform and authentication security incidents
  - `id` (BIGINT UNSIGNED, Primary Key)
  - `event_type` (VARCHAR(50), indexed)
  - `severity` (VARCHAR(20), indexed — 'low', 'medium', 'high', 'critical')
  - `account_identifier` (VARCHAR(255), nullable, indexed — masked format)
  - `ip_address` (VARCHAR(45), indexed)
  - `user_agent` (TEXT, nullable)
  - `metadata` (JSON, nullable — sanitized)
  - `is_reviewed` (BOOLEAN, default false, indexed)
  - `reviewed_by` (FOREIGN KEY -> users.id, nullOnDelete)
  - `reviewed_at` (TIMESTAMP, nullable)
  - `admin_notes` (TEXT, nullable)
  - `created_at`, `updated_at` (TIMESTAMPS)
- `security_alert_notifications`: Delivery audit for automated administrator incident alerts
  - `id` (BIGINT UNSIGNED, Primary Key)
  - `security_event_id` (FOREIGN KEY -> security_events.id, cascadeOnDelete)
  - `recipient_email` (VARCHAR(255), indexed)
  - `notification_channel` (VARCHAR(50), default 'mail')
  - `delivery_status` (VARCHAR(30), default 'sent', indexed — 'sent', 'failed')
  - `sent_at` (TIMESTAMP, nullable)
  - `created_at`, `updated_at` (TIMESTAMPS)
- `services`: Published technology practice areas
- `projects`: Portfolio case studies and deliverables
- `applications`: Inbound collaborator and partner applications (statuses: 'pending', 'under_review', 'approved', 'rejected', 'withdrawn')
- `inquiries`: Client inquiry pipeline with tracking tokens
- `testimonials`: Verified client endorsements
- `articles`: Insights and technical articles
- `collaborator_profiles` & `partner_profiles`: Network roster metadata
- `error_reports`: Telemetry and diagnostic issue logs

### 2.5 `founders`, `founder_social_links` & `founder_portfolio_links` (Milestone 17)
Dynamic leadership and founder management for the public About page:
- `founders`:
  - `id` (BIGINT UNSIGNED, Primary Key)
  - `name` (VARCHAR(255), required)
  - `role` (VARCHAR(255), required)
  - `short_description` (TEXT, required — professional biography)
  - `profile_image` (VARCHAR(255), nullable — public disk storage path)
  - `display_order` (INTEGER, default 0, indexed)
  - `is_active` (BOOLEAN, default true, indexed — controls visibility on public About page)
  - `created_at`, `updated_at` (TIMESTAMPS)
- `founder_social_links`:
  - `id` (BIGINT UNSIGNED, Primary Key)
  - `founder_id` (FOREIGN KEY -> founders.id, cascadeOnDelete, indexed)
  - `platform_name` (VARCHAR(100), required)
  - `profile_url` (VARCHAR(500), required, HTTPS enforced)
  - `icon_identifier` (VARCHAR(100), default 'link')
  - `accessible_label` (VARCHAR(255), nullable)
  - `display_order` (INTEGER, default 0, indexed)
  - `created_at`, `updated_at` (TIMESTAMPS)
- `founder_portfolio_links`:
  - `id` (BIGINT UNSIGNED, Primary Key)
  - `founder_id` (FOREIGN KEY -> founders.id, cascadeOnDelete, indexed)
  - `title` (VARCHAR(255), required)
  - `url` (VARCHAR(500), required, HTTPS enforced)
  - `description` (TEXT, nullable)
  - `display_order` (INTEGER, default 0, indexed)
  - `created_at`, `updated_at` (TIMESTAMPS)

## 3. Database Environment Enforcement & Migration Integrity

### 3.1 Migration Audit & Target Database Verification

All 22 application migrations have executed and are recorded in the `migrations` table in both `business_db` and `business_db_test`:

1. `0001_01_01_000000_create_users_table`
2. `0001_01_01_000001_create_cache_table`
3. `0001_01_01_000002_create_jobs_table`
4. `2026_11_02_000001_enhance_users_table`
5. `2026_11_02_000002_create_activity_logs_table`
6. `2026_11_02_000003_create_services_table`
7. `2026_11_02_000004_create_projects_table`
8. `2026_11_02_000005_create_applications_table`
9. `2026_11_02_000006_create_inquiries_table`
10. `2026_11_02_000007_create_testimonials_table`
11. `2026_11_02_000008_create_articles_table`
12. `2026_11_02_000009_create_site_settings_table`
13. `2026_11_02_000010_create_social_links_table`
14. `2026_11_02_000011_create_profiles_table`
15. `2026_11_02_000012_create_error_reports_table`
16. `2026_11_03_000001_create_business_addresses_table`
17. `2026_11_03_000002_create_collaboration_settings_table`
18. `2026_11_03_000003_create_security_events_table`
19. `2026_11_03_000004_create_security_alert_notifications_table`
20. `2026_11_03_000005_create_founders_table`
21. `2026_11_03_000006_create_founder_social_links_table`
22. `2026_11_03_000007_create_founder_portfolio_links_table`

### 3.2 Non-Destructive Production Protection Policy

- Automated test runs strictly target `business_db_test` via connection `mysql_testing`.
- `App\Services\DatabaseSafetyGuard::enforceTestingSafety()` executes before every test suite run:
  - Verifies that active database driver is strictly MySQL/MariaDB.
  - Verifies that active test database is `business_db_test`.
  - Aborts immediately with `CRITICAL DATABASE SAFETY VIOLATION` if tests ever target `business_db`.
  - Guarantees production data in `business_db` is permanently isolated and protected against truncation or alteration during test execution.
