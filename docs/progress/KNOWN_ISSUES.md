# Known Issues & Architectural Resolutions

This document records technical obstacles encountered during implementation, their root causes, and verified engineering resolutions.

---

### Issue 1: Missing PHP 8.4 XML/DOM Extensions in Host Container
- **Symptom:** `Class "DOMDocument" not found` when executing `artisan` commands with Termwind or running PHPUnit tests.
- **Root Cause:** The minimal container base image lacked the standard `php8.4-xml` package.
- **Resolution:**
  - Standard Debian binary extensions (`dom.so`, `xml.so`, `simplexml.so`, `xmlreader.so`, `xmlwriter.so`, `xsl.so`) were extracted into `storage/php-extensions/usr/lib/php/20240924/`.
  - INI definitions were established in `storage/php-extensions/ini/`.
  - `artisan` was configured to prepend `PHP_INI_SCAN_DIR=:storage/php-extensions/ini` before launching child processes, ensuring seamless extension availability across all terminal commands and tests without requiring root permissions.

---

### Issue 2: MariaDB Port 3306 Collision & Read-Only `/run/mysqld`
- **Symptom:** MariaDB daemon failed to bind on TCP port 3306 (`Address already in use`) and crashed on PID creation in `/run/mysqld`.
- **Root Cause:** Container network isolation and a read-only root filesystem prevented default daemon operation.
- **Resolution:**
  - MariaDB was initialized in `/tmp/mysql-data` using `mariadb-install-db`.
  - Started with `--skip-networking --socket=/tmp/mysql.sock --pid-file=/tmp/mysql.pid`.
  - Both production database (`thetechcraft`) and test database (`thetechcraft_test`) communicate exclusively over the local unix socket `/tmp/mysql.sock`.

---

### Issue 3: Variable Name Collision with Laravel's `$errors` ViewErrorBag
- **Symptom:** `BadMethodCallException: Method Illuminate\Database\Eloquent\Collection::any does not exist` when accessing `/admin/diagnostics/errors`.
- **Root Cause:** `DiagnosticsController@errors` passed a paginated collection named `$errors` to the view. In Laravel Blade, `$errors` is automatically injected into all views as a `ViewErrorBag`. Passing a custom `$errors` collection shadowed the framework object, breaking the layout's `@if ($errors->any())` check.
- **Resolution:**
  - Renamed the controller variable and view parameter to `$errorReports`.
  - Preserved standard Laravel error bag functionality across all layouts.

---

### Issue 4: Blade `@context` Directive Collision in JSON-LD Structured Data
- **Symptom:** `ParseError: syntax error, unexpected end of file, expecting "elseif" or "else" or "endif"` when rendering public layout.
- **Root Cause:** Schema.org JSON-LD requires the `@context` property. In modern Laravel Blade, `@context(...)` is a compiled directive. Blade interpreted the literal JSON text `@context": "https://schema.org"` as an unclosed Blade directive.
- **Resolution:**
  - Formatted Schema.org structured data using `{!! json_encode([...], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}` inside the `<script type="application/ld+json">` block.
  - This completely prevents Blade directive parsing collisions and guarantees syntactically valid JSON output.

---

### Issue 5: Single Secret File Requirement (`secrets/business.env`)
- **Symptom:** Risk of fallback to insecure or untracked `.env` files.
- **Root Cause:** Strict mandate in `instructions.md` that only `secrets/business.env` must be used.
- **Resolution:**
  - `bootstrap/app.php` explicitly configures `$app->useEnvironmentPath(...)` to `secrets/` and `$app->loadEnvironmentFrom('business.env')`.
  - `.gitignore` was updated to explicitly ignore `secrets/*.env` while preserving template configurations.

---

### Issue 6: UI Deviation in Hero Curved Geometry & Header Primary Navigation
- **Symptom:** The initial homepage implementation rendered a narrow curved panel that did not match the original visual design, and wrapped navigation in an unexpanded desktop `<details>` disclosure which omitted visible desktop links.
- **Root Cause:** Approximating the hero boundary with a fixed right-side container crop rather than a true full-width cubic Bézier vector curve, and using `<details>` for both desktop and mobile navigation.
- **Resolution:**
  - Dedicated static asset created at `public/assets/images/hero-bg.png` from the authentic design reference with clean background and zero text artifacts.
  - Implemented exact sweeping convex curve path (`M 0,0 L 620,0 C 660,150 590,438 360,600 L 0,600 Z`) with secondary blue rim stroke and floating dark crescent ribbon swoosh (`#0b101d`).
  - Restored semantic 3-column flexbox header with visible desktop links (`Home`, `Solutions`, `Projects`, `About`, `Our Network`, `Insights`, `Contact`), authentic circular SVG logo, orange title, white tagline, and unclipped `Request a Consultation` pill button.
  - Provided accessible mobile drawer toggle with vanilla JavaScript.
  - Verified across 12 viewports with Chromium headless screenshots.

---

### Issue 7: Potential Silent Fallbacks in Database Configuration & Environment Enforcement
- **Symptom:** Risk of batching and failed queue jobs falling back to `sqlite` defaults (`config/queue.php`), arbitrary database names (`laravel`/`root` in `config/database.php`), or silently falling back to root `.env` if custom environment files were missing or unreadable.
- **Root Cause:** Standard Laravel boilerplate configurations contained fallback values `'database' => env('DB_CONNECTION', 'sqlite')` in `config/queue.php`, default connection parameters in `config/database.php`, and standard Dotenv `safeLoad()` does not fail if a custom environment file is absent.
- **Resolution:**
  - Replaced SQLite queue connection defaults in `config/queue.php` (lines 106 & 125) with `'mysql'`.
  - Removed arbitrary fallback defaults (`laravel`, `root`) from `config/database.php` MySQL and MariaDB connection blocks to guarantee missing credentials cause controlled configuration errors rather than connecting to arbitrary databases.
  - Implemented pre-bootstrap verification in `bootstrap/app.php` throwing a fatal `RuntimeException` if any unauthorized environment file (`.env`, `.env.local`, `.env.production`, `.env.staging`) is detected or if `secrets/business.env` is missing.
  - Enforced MySQL/MariaDB driver and non-empty database credentials in `AppServiceProvider::boot()`, prohibiting runtime fallback to SQLite or temporary databases.
  - Developed protected CLI diagnostic command `php artisan db:diagnostic` and Super Admin web panel at `/admin/diagnostics/database` providing real-time compliance metrics with credentials redacted.
  - Hardened database failure handling in `bootstrap/app.php` to log sanitized critical errors and serve a user-friendly generic HTTP 500 view (`resources/views/errors/500.blade.php`) without leaking credentials, SQL queries, or internal IP/port topology.
  - Added 12 automated verification tests in `tests/Feature/DatabaseConfigurationTest.php` with 100% pass rate.

---

### Issue 8: Hardcoded Business Information and Dedicated MySQL Test Database Enforcement
- **Symptom:** Physical contact addresses, telephone numbers, emails, and social media URLs were hardcoded into Blade layouts and controllers with fallback placeholder strings (`+254 700 000 000`, `info@thetechcraft.co.ke`), and automated tests risked targeting or mutating production database records.
- **Root Cause:** Views and controllers used static strings or hardcoded fallbacks in `SiteSetting::get()`, and PHPUnit environment settings in `phpunit.xml` had not explicitly separated production (`business_db`) from testing (`business_db_test`) under MySQL.
- **Resolution:**
  - Migrated `business_addresses` schema and built `App\Models\BusinessAddress` with scopes and formatted address accessor.
  - Built centralized caching services (`BusinessSettingsService`, `BusinessAddressService`, `BusinessSocialLinksService`) with automatic cache clearing on create, update, delete, or toggle actions.
  - Injected dynamic settings and address models globally to all Blade views via view composer in `AppServiceProvider`.
  - Completely eliminated all hardcoded emails, phones, addresses, and social links from all Blade views, enforcing zero dummy fallback strings (missing fields show clean empty states).
  - Built comprehensive admin modules for Addresses (`/admin/settings/addresses`), Business Settings (`/admin/settings/business`), and Social Media (`/admin/settings/social`) with HTTPS validation and activity logging.
  - Defined dedicated `mysql_testing` connection targeting `business_db_test` in `config/database.php` and configured `phpunit.xml` to strictly run tests on `mysql_testing`.
  - Implemented `App\Services\DatabaseSafetyGuard::enforceTestingSafety()` on `TestCase::setUp()`, verifying MySQL driver, verifying active test database is `business_db_test`, and throwing an immediate fatal safety violation if tests attempt to target `business_db`.
  - Verified 100% test pass rate with 69 passing tests across 430 assertions.

---

### Issue 9: Integrity Constraint Violation in ActivityLog on Failed Authentication (SQLSTATE 23000 / 1452)
- **Symptom:** `SQLSTATE[23000]: Integrity constraint violation: 1452 Cannot add or update a child row: a foreign key constraint fails (business_db.activity_logs, CONSTRAINT activity_logs_user_id_foreign FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL)` when a login attempt failed (`auth.failed`).
- **Root Cause:**
  1. `ActivityLog::log()` defaulted to `'user_id' => auth()->id()`.
  2. In Laravel's `SessionGuard`, `auth()->id()` falls back to `$session->get(...)` even when `$this->user()` is null or when the user is unauthenticated. If a client sent a request with a stale or non-existent session user ID (e.g. from an earlier test session or deleted user account), `auth()->id()` returned that integer.
  3. Attempting to insert an unverified `user_id` into `activity_logs` triggered MySQL's foreign key check against `users.id`, causing a 500 error.
- **Resolution:**
  1. Hardened `ActivityLog::log()` to check `auth()->check()` before resolving `auth()->id()`.
  2. Added existence verification: `User::where('id', $resolvedUserId)->exists()`. If the user does not exist in the database, `user_id` is automatically set to `null` to guarantee foreign key integrity.
  3. Wrapped `ActivityLog::log()` creation in `try...catch (\Throwable $e)` to prevent any logging exception from interrupting user-facing flows.
  4. Explicitly set `userId: null` in `AuthController::login()` for `auth.failed` events since failed authentication attempts originate from unauthenticated requesters.
  5. Added automated regression test `test_failed_login_with_stale_session_does_not_trigger_foreign_key_violation` to `tests/Feature/AuthenticationTest.php`.


---

### Issue 10: Collaboration Lifecycle State & Concurrency Safety on Application Approvals
- **Symptom:** Risk of race conditions during concurrent administrator approvals exceeding the configured collaborator capacity, and public applications becoming accessible without explicit administrative intent.
- **Root Cause:** Without a dedicated configuration entity and locking strategy, simultaneous approvals can increment the approved count past the threshold before auto-closure evaluates, and default empty databases might fall back to an open recruitment state.
- **Resolution:**
  1. Created `collaboration_settings` schema with default `is_open = false`.
  2. Implemented `CollaborationSetting::isOpen()` and `CollaborationManager::isOpen()` strictly evaluating to `false` when no configuration row exists, ensuring applications remain closed out-of-the-box.
  3. Enforced capacity checks inside an atomic database transaction with `lockForUpdate` on both application and setting rows (`$setting = CollaborationSetting::lockForUpdate()->first()`), guaranteeing sequential, idempotent auto-closure when the capacity threshold is reached.
  4. Blocked explicit reopening if current approved count >= capacity, requiring administrators to first increase capacity.
  5. Implemented server-side direct HTTP rejection (HTTP 403) for closed submissions to `/network/apply/collaborator`.
  6. Enforced server-side rate limits on Login (5 failed / 15m), Inquiries (5 / 15m), Collaborator applications (3 / 60m), Partner applications (3 / 60m), and Invitations (5 / 15m).
  7. Implemented 15-minute alert deduplication window per event type and source IP, and guaranteed email delivery failures are logged with status `failed` without interrupting incident logging.

---

### Issue 11: Testing Image File Uploads in PHP CLI Without Native GD Extension
- **Symptom:** `LogicException: GD extension is not installed.` when executing tests calling `UploadedFile::fake()->image()`.
- **Root Cause:** In minimal PHP runtime containers without `php8.4-gd`, Laravel's test file factory attempts to call `imagecreatetruecolor()`.
- **Resolution:**
  - Implemented `createFakeImage()` helper utilizing `UploadedFile::fake()->createWithContent($filename, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='))`.
  - Supplies authentic PNG/JPEG byte streams satisfying Laravel's `image`, `mimes:jpeg,jpg,png,webp`, and `max:5120` validators with 100% fidelity without depending on GD.
