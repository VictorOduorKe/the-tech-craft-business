# Security Guidelines — TheTechCraft Business Platform

## 1. Core Security Policies

Security is non-negotiable and baked into every layer of the platform from day one.

### 1.1 Single Secret Environment File
- The only application configuration file is `secrets/business.env`.
- It is located outside the public web root (`public/`) and excluded from Git via `.gitignore`.
- Default `.env` files are rejected. No secrets or credentials may exist in application source code, views, or client-side assets.

### 1.2 Cross-Site Request Forgery (CSRF) Protection
- All state-changing POST, PUT, PATCH, and DELETE routes must include Laravel's `@csrf` token directive.
- Laravel method spoofing (`@method('PUT')`, `@method('DELETE')`) must be used for semantic HTTP actions.
- Any client-side AJAX/fetch request must pass the `X-CSRF-TOKEN` header extracted from `<meta name="csrf-token" content="{{ csrf_token() }}">`.
- GET requests must strictly be idempotent and never mutate application state.

### 1.3 Cross-Site Scripting (XSS) Prevention
- All user-generated content must be escaped via Blade syntax `{{ $variable }}`.
- Unescaped `{!! !!}` is strictly forbidden for any unvalidated or user-submitted input.
- Any rich text content must pass through strict sanitization allowlisting only safe formatting tags (`<p>`, `<b>`, `<i>`, `<ul>`, `<li>`, `<a>`).
- All interactive DOM manipulations must use `textContent` rather than `innerHTML`.

### 1.4 SQL Injection Protection
- All database queries must be executed via Eloquent ORM or parameterized query bindings (`whereRaw('status = ?', [$status])`).
- Sorting, filtering, and ordering columns must be strictly validated against hardcoded allowlists.

### 1.5 Authentication & Session Hardening
- Passwords must be hashed using strong algorithms (`bcrypt` with cost factor 12).
- Session IDs must be regenerated upon authentication (`$request->session()->regenerate()`) to prevent session fixation.
- Sessions must be invalidated and flushed on logout.
- Cookie flags: `HttpOnly`, `Secure` (over HTTPS), and `SameSite=Lax` or `Strict`.
- **Login Attempt Policy**: Maximum 5 failed login attempts per 15-minute window (`900s`). The 5th failed attempt triggers a temporary 15-minute restriction lockout. The counter resets after 15 minutes, and successful authentication immediately clears the counter. Generic error messages prevent username enumeration.

### 1.6 Role-Based Authorization & IDOR Prevention
- Four discrete roles: `super_admin`, `admin`, `collaborator`, `partner`.
- Every protected route must be gated by server-side middleware and Laravel policies.
- UI button/link visibility checks in Blade are never sufficient on their own.
- Insecure Direct Object References (IDOR) must be prevented by scoping database queries to the authenticated user's assigned scope (e.g., `$collaborator->projects()->findOrFail($id)`).

### 1.7 File Upload Security
- Strict MIME type verification using `File` validation rules (`mimes:pdf,doc,docx,png,jpg,webp`).
- Maximum file sizes strictly enforced (e.g. 10MB for documents, 5MB for images).
- Stored files must be assigned randomized cryptographic names (`Str::uuid()`) rather than client-supplied filenames.
- Private documents (resumes, NDAs, project attachments) must be stored in `storage/app/private/` and served only through authorized controller streaming endpoints.

### 1.8 HTTP Security Headers
All responses must include standard defensive headers:
- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: SAMEORIGIN`
- `Referrer-Policy: strict-origin-when-cross-origin`
- `Permissions-Policy: camera=(), microphone=(), geolocation=()`
- `Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'self';`
- `Strict-Transport-Security: max-age=31536000; includeSubDomains` (enabled in production).

### 1.9 Database Credential & Topology Protection
- Database host, port, unix socket, credentials, and raw SQL queries are strictly classified as sensitive secrets.
- Front-end error views must NEVER display database connection parameters, internal IP addresses, ports, or raw exception stack traces.
- When database disruptions occur, the application catches `PDOException` and `QueryException` in `bootstrap/app.php`, logs a sanitized critical message server-side with credentials redacted, and displays a user-friendly generic HTTP 500 page (`resources/views/errors/500.blade.php`).
- The system prohibits silent fallback to SQLite, SQLite in-memory (`:memory:`), or default database identifiers (e.g. `laravel`, `root`). If MySQL configuration is invalid or missing, bootstrap halts safely with a logged configuration failure.

### 1.10 Protected Architecture & Diagnostic Access Control
- Architecture diagnostic endpoints (e.g. `/admin/diagnostics/database` and `/admin/diagnostics/errors`) are strictly gated behind `role:super_admin` middleware. Standard administrators, collaborators, partners, and unauthenticated guests are denied access with HTTP 403 or 302 redirect.
- The CLI diagnostic command `php artisan db:diagnostic` outputs verified compliance status and masked endpoint paths, redacting all database credentials.


### 1.10 Database Safety Guard & Test Isolation
- Automated test suites (`php artisan test`) are strictly prevented from targeting or modifying the runtime production database (`business_db`).
- `DatabaseSafetyGuard::enforceTestingSafety()` executes in test lifecycle assertions:
  - Validates active driver is strictly MySQL/MariaDB.
  - Validates active test database matches `DB_DATABASE_TEST` (`business_db_test`).
  - Aborts immediately if tests attempt to execute against `DB_DATABASE` (`business_db`).
- Hardcoded fallback dummy contact information (e.g. `+254 700 000 000`, `info@thetechcraft.co.ke`) is strictly prohibited. Missing records render neutral empty states rather than fictitious contact info.
- All administrator-submitted external links (e.g., social media URLs, Google Maps URLs) are strictly validated to require encrypted `https://` transport.


### 1.11 Global Form Rate Limiting Matrix
Server-side rate limiting is enforced on all public and state-changing forms:
- `login`: 5 failed attempts / 15 minutes (`900s`) per normalized email/IP, plus IP-wide flood controls.
- `inquiries`: 5 submissions / 15 minutes per IP.
- `collaborator_application`: 3 submissions / 60 minutes per IP.
- `partner_application`: 3 submissions / 60 minutes per IP.
- `invitations`: 5 attempts / 15 minutes per IP.
- `registration`: 5 attempts / 15 minutes per IP.
- `password_reset`: 3 attempts / 15 minutes per IP.
- `newsletter`: 5 subscriptions / 60 minutes per IP.
- Excess submissions return HTTP 429 Too Many Requests with informative retry headers.

### 1.12 Persistent Security Event Audit & Administrator Alerts
- All suspicious authentication and rate-limiting incidents are permanently logged to MySQL `security_events`.
- Zero credentials or tokens stored: plain passwords, reset tokens, OTPs, and sensitive payload parameters are strictly redacted or filtered.
- Account identifiers are masked prior to storage (e.g. `ad***@thetechcraft.co.ke`).
- High-severity incidents (`login_threshold_exceeded`, `suspicious_ip_activity`) trigger automated email notifications to verified administrator addresses (`SecurityAlertMail`).
- Alerts are deduplicated within a rolling 15-minute window for identical event types and IP origins to prevent alert fatigue.
- Email delivery errors are logged with status `failed` in `security_alert_notifications` without aborting incident recording.

### 1.13 Dynamic Leadership & Asset Security
- Founder profile photo uploads validate binary MIME signatures (`jpeg, jpg, png, webp`) and a 5MB size limit.
- Uploaded portrait assets are cryptographically hashed and isolated to `storage/app/public/founders/`.
- Automatic disk cleanup: replacing a portrait photo or deleting a founder profile executes an automated unlink hook in `Founder::booted()`, preventing orphaned binary debris on the filesystem.
- External profile and portfolio links strictly enforce `regex:/^https?:\/\//i` and reject unsafe URI schemes (e.g., `javascript:`, `data:`, `vbscript:`).
- All outbound external links are rendered with `rel="noopener noreferrer"` and `target="_blank"` attributes.
