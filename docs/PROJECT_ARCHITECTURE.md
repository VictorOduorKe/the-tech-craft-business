# Project Architecture — TheTechCraft Business Platform

## 1. System Overview

TheTechCraft Business & Collaboration Platform is an independent, production-ready corporate application built as a **Modular Laravel Monolith** using **Laravel 12** and **MySQL**. It serves two primary functions:
1. A public-facing corporate website that markets TheTechCraft's digital engineering and consulting solutions.
2. A secure collaboration and business management portal for managing clients, inquiries, vetted technical collaborators, partner organizations, and project lifecycles.

## 2. Architectural Principles & Non-Negotiables

- **Pure Laravel Framework**: Entire application logic is implemented in Laravel routing, controllers, middleware, Form Requests, policies, and Eloquent ORM.
- **Blade Only Frontend**: All public, administration, collaborator, and partner pages are server-rendered with Laravel Blade. No React, Vue, Next.js, or Inertia.js are used.
- **Single Secret Environment File**: The only environment file is `secrets/business.env` located outside the public root. No `.env` fallback is loaded.
- **Secure by Design**: Server-side authorization on every action, strict CSRF validation, output escaping against XSS, parameterized queries against SQL injection, and HTTP security headers.
- **Controlled Content Management**: All dynamic content (homepage copy, services, projects, contacts, social media, SEO tags, navigation) is stored in MySQL and editable by administrators without arbitrary code execution vulnerabilities.
- **Centralized Error Monitoring**: Server-side capture of unhandled exceptions and sanitized client runtime reports stored in an audited diagnostic database table.

## 3. Technology Stack

| Layer | Technology | Purpose |
|---|---|---|
| Runtime | PHP 8.4+ | Core execution runtime |
| Framework | Laravel 12.x | Application framework |
| Database | MySQL / MariaDB | Relational database storage |
| Templating | Laravel Blade | Server-rendered HTML |
| Styling | CSS3 & Design Tokens | Vanilla CSS variables (`--navy-primary`, etc.) |
| Icons | Material Design Icons | SVG-based icons from controlled catalogue |
| Testing | PHPUnit 11 | Backend feature, unit, and security tests |
| Session & Cache | Database / File drivers | Secure server-side sessions and caching |

## 4. User Roles & Authorization Matrix

The application provides four distinct roles with granular permissions:

1. **Super Administrator**:
   - Complete administrative oversight.
   - User, role, and permission management.
   - System error diagnostics and audit logs.
   - Global site settings, contact details, and social links.
2. **Administrator**:
   - Content management (Services, Projects, Articles, Testimonials).
   - Inquiries and client proposal handling.
   - Collaborator and partner application reviews.
   - Project coordination.
3. **Collaborator**:
   - Technical profile, skills, and portfolio management.
   - Assigned project viewing and status updates.
   - Secure invitation onboarding.
4. **Business Partner**:
   - Organization profile and representative management.
   - Assigned joint venture project viewing and updates.

## 5. Folder Structure Mapping

```
thetechcraft-business/
├── app/
│   ├── Enums/                 # Application enums (Role, InquiryStatus, ProjectStatus, etc.)
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/         # Administrative controllers
│   │   │   ├── Auth/          # Authentication & invitation controllers
│   │   │   ├── Collaborator/  # Collaborator portal controllers
│   │   │   ├── Partner/       # Partner portal controllers
│   │   │   └── Public/        # Public web controllers
│   │   ├── Middleware/        # Security headers, role guards, account status checks
│   │   └── Requests/          # Dedicated Laravel Form Request validators
│   ├── Models/                # Eloquent models with relations and policies
│   ├── Notifications/         # Email notifications for inquiries and approvals
│   ├── Policies/              # Granular authorization policies
│   └── Services/              # Error logger, icon catalogue, SEO metadata generators
├── bootstrap/
│   └── app.php                # App configuration & custom secrets/business.env loading
├── config/
│   ├── business.php           # Business-specific settings & defaults
│   ├── database.php           # MySQL connection definitions
│   └── ...
├── database/
│   ├── migrations/            # Version-controlled schema migrations
│   ├── seeders/               # Initial roles, admin account, settings, and baseline data
│   └── factories/
├── docs/                      # Comprehensive technical documentation
├── public/                    # Web root (styles.css, assets, index.php)
├── resources/
│   └── views/
│       ├── layouts/           # app.blade.php, admin.blade.php, portal.blade.php
│       ├── components/        # Blade UI components (cards, forms, alerts, icons)
│       ├── pages/             # Public pages (home, solutions, projects, about, network, contact)
│       ├── admin/             # CMS and management views
│       ├── collaborator/      # Collaborator dashboard and profile views
│       ├── partner/           # Business partner views
│       └── emails/            # Mailable notification Blade templates
├── routes/
│   ├── web.php                # Public and authenticated web routes
│   └── console.php            # Artisan console commands
├── secrets/
│   ├── business.env           # Ignored active configuration file
│   └── business.env.example   # Safe template without secrets
└── tests/
    ├── Feature/               # Feature route and workflow tests
    ├── Security/              # CSRF, XSS, IDOR, SQLi, and authorization tests
    └── Unit/                  # Business logic unit tests
```

## 6. Single Source Environment & Database Architecture Enforcement

The application implements strict, automated architecture controls to guarantee data integrity, single-source-of-truth configuration, and prevent accidental fallback to non-production or temporary database drivers:

1. **Single Source of Environment Configuration (`secrets/business.env`)**:
   - The application strictly loads `secrets/business.env`.
   - Bootstrap (`bootstrap/app.php`) asserts that no unauthorized `.env`, `.env.local`, `.env.production`, or `.env.staging` files exist in the project root. If detected, bootstrap halts immediately with a fatal `RuntimeException`.
   - The application does not silently fall back to default root `.env`.

2. **Mandatory MySQL/MariaDB Driver Enforcement**:
   - `config/database.php` default connection is `'mysql'`.
   - `config/queue.php` batching and failed jobs connections strictly target `'mysql'` (never sqlite).
   - In `AppServiceProvider::boot()`, runtime assertions verify that `config('database.default')` is `'mysql'` or `'mariadb'` and that the underlying driver is `'mysql'` or `'mariadb'`.
   - Fallbacks to SQLite, `:memory:`, temporary databases, or default database names (e.g. `'laravel'`, `'root'`) are eliminated.
   - If configuration is incomplete or missing, bootstrap halts with a logged critical error without attempting fallback databases.

3. **Protected Diagnostic Procedure**:
   - **CLI Suite**: `php artisan db:diagnostic` checks active connection name, driver name (`DB::connection()->getDriverName()`), active database name (`DB::connection()->getDatabaseName()`), server response (`SELECT 1`), migration status, and masked endpoint info with credentials completely redacted.
   - **Super Admin UI Panel**: Accessible exclusively to Super Admins at `/admin/diagnostics/database` providing real-time compliance metrics, engine version, and connection state.

4. **Safe Failure Handling & Front-End Protection**:
   - Database unavailability or query failures (`PDOException`, `QueryException`) are captured by `bootstrap/app.php` exception handlers.
   - A critical server-side error is logged with host, port, credentials, and SQL queries redacted.
   - The user is served a branded, user-friendly HTTP 500 error page (`resources/views/errors/500.blade.php`) or sanitized JSON without leaking internal database topology, stack traces, or credentials.


## 7. Database-Driven Business Information Architecture (Milestone 15)

To eliminate hardcoded corporate data and ensure strict single-source database governance:

1. **Zero Hardcoded Business Information**:
   - Physical addresses, emails, phone numbers, WhatsApp lines, operating hours, Google Maps URLs, and social profiles are retrieved strictly from MySQL (`business_addresses`, `site_settings`, `social_links`).
   - Hardcoded fallback strings (e.g. `+254 700 000 000`, `info@thetechcraft.co.ke`) have been removed from all Blade templates, controllers, and services. Missing records render graceful, neutral empty states rather than fictitious contact info.

2. **Centralized Caching Services**:
   - `BusinessSettingsService`: Caches key-value pairs (`business_settings_all`). Clears cache on administrative updates and logs audit events to `activity_logs`.
   - `BusinessAddressService`: Caches active addresses (`business_addresses_active`) and primary location (`business_address_primary`). Handles primary toggling (ensuring exactly one primary headquarters) and full CRUD.
   - `BusinessSocialLinksService`: Caches active social links (`business_social_links_active`). Enforces HTTPS URLs and manages display order and active/disabled states.

3. **Global View Composer**:
   - Registered in `AppServiceProvider::boot()`, automatically providing `$businessSettings`, `$businessSocialLinks`, `$businessAddresses`, and `$primaryAddress` to all rendered Blade views and JSON-LD schema without repetitive controller boilerplate.

4. **Administration Controls**:
   - Dedicated admin management at `/admin/settings/business`, `/admin/settings/addresses`, and `/admin/settings/social`.
   - Complete CRUD, status toggling, primary location selection, and audit logging.

## 8. Dedicated MySQL Test Database Enforcement

1. **Environment Configuration**:
   - Production / Runtime database: `business_db` (from `DB_DATABASE` in `secrets/business.env`).
   - Testing database: `business_db_test` (from `DB_DATABASE_TEST` in `secrets/business.env`).
   - Both target the same authenticated MySQL server instance on the local socket (`/tmp/mysql.sock`).

2. **DatabaseSafetyGuard**:
   - Executed on `TestCase::setUp()` before running test cases.
   - Asserts driver is strictly MySQL/MariaDB.
   - Asserts active test connection matches `DB_DATABASE_TEST` (`business_db_test`).
   - Asserts active test connection does NOT match `DB_DATABASE` (`business_db`). If equal, aborts immediately with a fatal `CRITICAL DATABASE SAFETY VIOLATION` error.
   - Guaranteed production isolation: destructive test runs (`DatabaseTransactions` or test migrations) never truncate or touch production data.


## 9. Collaboration Lifecycle Management Architecture

To guarantee strict administrative control over collaborator onboarding and capacity:

1. **Default Closed Behavior**:
   - The public collaborator application endpoint (`/network/apply/collaborator`) is strictly **CLOSED by default**.
   - If no configuration row exists in `collaboration_settings`, `CollaborationManager::isOpen()` evaluates to `false`.
   - Seeding, deployment, or server restarts never inadvertently open applications.

2. **Capacity Enforcement & Auto-Closure**:
   - Configured via `required_collaborators` (positive integer > 0).
   - Only active, approved collaborator applications contribute to capacity: `Application::where('type', 'collaborator')->where('status', 'approved')->count()`. Pending, under review, rejected, and withdrawn applications do not count.
   - When the threshold is reached upon approval, the backend automatically transitions the state to `CAPACITY REACHED` (`is_open = false`, `closure_reason = 'capacity_reached'`).
   - Concurrency protection: Executed inside a database transaction with `lockForUpdate` on both application and setting records, preventing race conditions from exceeding capacity.

3. **Explicit Reopening Workflow**:
   - Reopening requires explicit administrator action in `/admin/collaboration`.
   - If approved collaborators equal or exceed current capacity, reopening is rejected until the administrator increases the capacity setting.
   - Increasing capacity does not automatically reopen applications (idempotent, explicit control).

4. **Direct Submission Rejection**:
   - Direct HTTP POST submissions to `/network/apply/collaborator` while closed are rejected with HTTP 403 and rendered with professional closed/capacity status messages.

## 10. Global Form Security & Authentication Defense Architecture

1. **Centralized Rate Limiting**:
   - Configured via `RateLimiter::for` in `AppServiceProvider`:
     - Login: Max 5 failed attempts per 15 minutes (`900s`) per email/IP pair, plus IP-level flood protection.
     - Contact / Inquiries: 5 submissions per 15 minutes.
     - Collaborator Applications: 3 submissions per 60 minutes.
     - Partner Applications: 3 submissions per 60 minutes.
     - Invitations: 5 attempts per 15 minutes.

2. **Login Attempt Protection Policy**:
   - 5 failed attempts within 15 minutes triggers a temporary restriction lockout.
   - The counter automatically resets after 15 minutes.
   - Successful authentication immediately clears the counter (`RateLimiter::clear`).
   - Generic public error messages prevent account enumeration.

3. **Persistent Security Event Monitoring & Alert Dispatch**:
   - Persisted in MySQL `security_events`: captures `event_type`, `severity` (`low`, `medium`, `high`, `critical`), masked account identifier (`ad***@domain.com`), client IP address, sanitized metadata, and review status.
   - Zero credentials logged: raw passwords, reset tokens, and OTP codes are strictly redacted.
   - Automated administrator alerts: High/critical severity incidents (such as 5th failed login or suspicious IP bursts) dispatch email notifications (`SecurityAlertMail`).
   - Deduplication: Alerts for the same incident type and IP are deduplicated within a 15-minute window to prevent email flooding.
   - Alert failure tolerance: Email delivery issues are recorded with status `failed` in `security_alert_notifications` without interrupting incident persistence.

## 11. Dynamic Founders and Leadership Architecture (Milestone 17)

1. **Zero Hardcoded Leadership Data**:
   - All founder names, designations, biographies, portrait photographs, and external links are stored dynamically in MySQL across `founders`, `founder_social_links`, and `founder_portfolio_links`.
   - Zero hardcoded names, mock profiles, or static URLs exist in Blade templates, CSS, JS, or JSON configuration.

2. **Public About Page Integration**:
   - Query strictly retrieves active profiles ordered by `display_order`: `Founder::with(['socialLinks', 'portfolioLinks'])->active()->ordered()->get()`.
   - If no active profiles exist, the section gracefully unmounts/hides without blank cards or visual artifacts.
   - Automatic fallback avatar: If no portrait photograph is uploaded, renders a stylish branded initials avatar (`$founder->initials`) derived dynamically from the full name.

3. **Administrative CRUD & Asset Lifecycle**:
   - Full management at `/admin/founders` with real-time KPI metrics, active status toggle, edit, and deletion with confirmation.
   - Image uploads validate MIME type (JPG, PNG, WebP) and maximum file size (5MB).
   - Deleting or replacing a profile image automatically unlinks and removes previous physical files from `storage/app/public/founders/`.
   - Dynamic JavaScript repeaters allow flexible, multi-channel social media profiles and featured portfolio link management.
   - Comprehensive audit logging via `ActivityLog` for all create, update, delete, and visibility toggle operations.
