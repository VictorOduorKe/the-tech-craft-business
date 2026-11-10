# System Analytics, Activity Monitoring & Operational Dashboard

## 1. Overview & Architecture

The **System Analytics & Monitoring** module is an enterprise-grade administrative telemetry system integrated directly into the monolithic Laravel architecture of **TheTechCraft Business Profile**.

The module provides administrators with complete visibility into:
- User actions and administrative operations.
- Business lead acquisition (inquiries, applications).
- Operational health, queue backlogs, and scheduler heartbeats.
- Error reporting with automatic deduplication.
- Visual trend analysis via locally bundled Chart.js diagrams.

### Design Principles
1. **Zero External Frontend Frameworks:** Implemented cleanly using Laravel Blade templates, scoped vanilla CSS (`public/styles.css`), and lightweight vanilla JavaScript (`public/admin-analytics.js`), strictly adhering to the prohibition of React/Vue/Inertia.
2. **Offline Local Charting:** Chart.js 4.4.7 is bundled directly in `public/vendor/chartjs/chart.umd.min.js` (202 KB), eliminating third-party CDN dependencies and external network leakage.
3. **Sensitive Data Sanitization:** Recursive metadata redaction prevents passwords, tokens, API keys, session secrets, OTPs, and private credentials from ever entering activity storage.
4. **Authentic Database Telemetry:** Zero synthetic or hardcoded metrics; all graphs, percentages, and KPIs are derived directly from actual database rows with previous-period comparison metrics.

---

## 2. Database Schema & Enhancements

### 2.1 Enhanced `activity_logs` Table
The migration `database/migrations/2026_11_10_000005_enhance_activity_logs_table.php` upgraded the existing legacy activity log table to support standardized telemetry:

| Column | Type | Description |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | Primary Key |
| `user_id` | `BIGINT UNSIGNED (Nullable)` | Foreign key to `users.id` (null for guest/system actions) |
| `event_type` | `VARCHAR(64)` | Standardized event enum (`create`, `update`, `delete`, `login`, `login_failed`, `system_error`, etc.) |
| `module` | `VARCHAR(64)` | Subsystem identifier (`projects`, `services`, `articles`, `auth`, `system`, `settings`, etc.) |
| `action` | `VARCHAR(255)` | Action verb / legacy descriptor |
| `description` | `TEXT (Nullable)` | Human-readable event summary |
| `subject_type`| `VARCHAR(255) (Nullable)` | Polymorphic entity class name |
| `subject_id` | `BIGINT UNSIGNED (Nullable)` | Entity primary key |
| `status` | `VARCHAR(32)` | Execution outcome (`success`, `failed`, `pending`, `warning`) |
| `correlation_id`| `VARCHAR(64) (Nullable)` | Request correlation identifier for distributed tracing |
| `ip_address` | `VARCHAR(45) (Nullable)` | IPv4 / IPv6 client origin |
| `user_agent` | `TEXT (Nullable)` | Client browser / API agent |
| `metadata` | `JSON (Nullable)` | Sanitized key-value context payload |
| `payload` | `JSON (Nullable)` | Backward-compatible payload store |
| `created_at` | `TIMESTAMP` | Timestamp of event occurrence |

#### Optimized Composite Indexes
```sql
CREATE INDEX idx_activity_module_created ON activity_logs (module, created_at);
CREATE INDEX idx_activity_event_type_created ON activity_logs (event_type, created_at);
CREATE INDEX idx_activity_status_created ON activity_logs (status, created_at);
CREATE INDEX idx_activity_user_created ON activity_logs (user_id, created_at);
CREATE INDEX idx_activity_correlation ON activity_logs (correlation_id);
```

### 2.2 Operational `error_reports` Table
Stores runtime exceptions and frontend errors with automatic deduplication:
- Unique error fingerprinting based on exception class, message, and source.
- Automated `occurrence_count` increments on recurring issues.
- `first_seen_at` and `last_seen_at` timestamps.
- Restricted stack traces accessible only to Super Administrators.

---

## 3. Centralized Activity Logging API

The `App\Models\ActivityLog` model provides a dual logging interface:

### 3.1 Modern Structured API: `ActivityLog::record()`
```php
use App\Models\ActivityLog;

ActivityLog::record([
    'user_id'        => auth()->id(),
    'event_type'     => ActivityLog::EVENT_UPDATE,
    'module'         => ActivityLog::MODULE_PROJECTS,
    'description'    => "Updated project [{$project->title}] external links",
    'subject_type'   => get_class($project),
    'subject_id'     => $project->id,
    'status'         => 'success',
    'metadata'       => [
        'github_repository_url' => $project->github_repository_url,
        'live_project_url'      => $project->live_project_url,
    ],
]);
```

### 3.2 Backward-Compatible API: `ActivityLog::log()`
Existing calls throughout the application (`ActivityLog::log($action, $subject, $payload)`) continue to work seamlessly. An internal inference engine automatically classifies:
- The target `module` based on subject class or action keyword.
- The `event_type` (`create`, `update`, `delete`, `login`, `file_upload`, etc.).
- The execution `status` (`success` or `failed`).
- Human-readable `description`.

### 3.3 Security & Metadata Redaction
`ActivityLog::sanitizeMetadata()` recursively scans all nested array keys, redacting sensitive parameters:
- Blacklisted keys: `password`, `password_confirmation`, `token`, `secret`, `api_key`, `otp`, `remember_token`, `authorization`, `credit_card`, `access_token`, `private_key`.
- Value replacement: `[REDACTED]`

---

## 4. Visual Analytics & Dashboard Features

The dashboard is accessible under **Admin → System Monitoring → Analytics Dashboard** (`/admin/monitoring/analytics`).

### 4.1 Summary Metric Cards (with Previous-Period Comparisons)
1. **Total Registered Users:** Total registered administrator and collaborator accounts.
2. **Active Users in Period:** Distinct operators executing actions, with $\pm X\%$ comparison to the prior period.
3. **Recorded Activities:** Aggregate activity volume compared to the previous period.
4. **Successful Operations:** Number and trend of successfully completed requests.
5. **Failed Operations:** Failures requiring diagnostic review.
6. **Administrative Logins:** Authentication sessions initiated.
7. **Content Operations:** Aggregate modifications across Projects, Services, Articles, and Testimonials.
8. **Submissions Received:** Combined leads from Client Inquiries and Collaboration Applications.

### 4.2 Interactive Time-Series Charts (Line)
1. **Total Activities Over Time:** System activity volume curve.
2. **Operations Trend (Success vs Failed):** Dual-line health trajectory.
3. **Authentication Activity:** Successful logins vs blocked attempts.
4. **User Growth & Registrations:** Onboarding velocity.
5. **Content Creation Velocity:** Publication frequency over time.
6. **Submissions & Leads Flow:** Client inquiries and application trajectory.

### 4.3 Categorical & Distribution Visualizations
- **Operations by Administrative Module (Bar):** Subsystem workload distribution.
- **Most Active Administrators (Bar):** Top operators ranked by administrative actions.
- **Project Management Operations (Bar):** Create, update, delete, and image management actions.
- **Submissions by Category (Bar):** Inquiries, Technical Collaborators, Business Partners.
- **CRUD Distribution (Doughnut):** Ratio of Create vs Update vs Delete operations.
- **Authentication Distribution (Doughnut):** Login vs Logout vs Login Failures.
- **Outcome Share (Doughnut):** Overall Success vs Failure percentage.

### 4.4 Date Range Filter Presets
- Today
- Yesterday
- Last 7 Days (Default)
- Last 30 Days
- Last 90 Days
- This Month
- Previous Month
- This Year
- Custom Date Range (`start_date` and `end_date`)

---

## 5. System Operations & Failure Classification

Located at `/admin/monitoring/operations`, this section provides infrastructure visibility:
- **Failure Classification Breakdown:**
  - **Authentication Blocks:** Rejected passwords, invalid credentials, rate limit events.
  - **Application Exceptions:** Unhandled 500 crashes and database query errors.
  - **Business Operation Constraints:** Validation errors, capacity limits, and permission denials.
- **Queue Worker Telemetry:**
  - Active queue driver inspection.
  - Pending jobs count.
  - Failed queue jobs counter and latest failed jobs table.
- **Task Scheduler Heartbeat:** Real-time indicator of cron execution status.

---

## 6. Authentication & Access Telemetry

Located at `/admin/monitoring/authentication`, this interface audits all access activity:
- Metrics for total logins, logouts, failed login attempts, and password resets.
- **Failed Authentication Investigation Stream:** Dedicated table highlighting suspicious activity, origin IP addresses, target user identities, and user agents.
- Complete chronological authentication event log with JSON inspection.

---

## 7. Operational Error Management

Located at `/admin/monitoring/errors`, this panel manages application stability:
- Filters by **Source** (`backend`, `frontend`), **Severity** (`critical`, `error`, `warning`, `info`), **Status** (`new`, `investigating`, `resolved`), and **Category**.
- **Role-Based Stack Trace Exposure:**
  - Super Administrators can inspect full, syntax-highlighted stack traces.
  - Regular Administrators view safe error summaries without stack traces.
- **Resolution Workflows:**
  - One-click error resolution (`POST /admin/monitoring/errors/{error}/resolve`).
  - Single error purge (`DELETE /admin/monitoring/errors/{error}`).
  - Bulk purge of all resolved records (`POST /admin/monitoring/errors/clear-resolved`).

---

## 8. System Health & Infrastructure Diagnostics

Located at `/admin/monitoring/health`, this diagnostic console checks live infrastructure:
- **Primary Database:** Connection state, ping latency in milliseconds, server engine version, schema table count.
- **Queue Subsystem:** Driver type, pending backlog, and failed queue items.
- **Storage & Disks:** Root storage writability, `storage/app` writability, public symlink status, PHP upload limits.
- **Cache Subsystem:** Driver type, live read/write test round-trip latency (ms).
- **Task Scheduler:** Heartbeat verification and cron cadence.
- **Mail Delivery:** Mailer driver and sender address verification.
- **Runtime Environment:** PHP version, Laravel framework version, memory limit, max execution time, and debug mode flag.
- **On-Demand Diagnostics:** A "Run Diagnostics Now" button (`POST /admin/monitoring/health/refresh`) bypasses cache to execute fresh probes.

---

## 9. Scheduled Tasks & Console Commands

Registered in `routes/console.php`:

### 9.1 `monitoring:heartbeat`
```bash
php artisan monitoring:heartbeat
```
- Records a fresh timestamp in `scheduler_last_heartbeat` cache.
- Scheduled to run **every minute** to verify cron execution.

### 9.2 `monitoring:prune-logs`
```bash
php artisan monitoring:prune-logs --days=90
```
- Prunes historical activity logs older than the specified retention window (default: 90 days).
- Scheduled to run **daily**.

---

## 10. Automated Test Verification

The test suite in `tests/Feature/Admin/SystemAnalyticsAndMonitoringTest.php` provides 100% coverage across 11 test scenarios and 110 assertions:
- Guest redirection and collaborator access protection (HTTP 403).
- Analytics dashboard rendering and Chart.js canvas elements.
- JSON data feed endpoint with full response schema validation.
- Activity log multi-parameter filtering and detail modal JSON.
- Metadata sanitization (verifying passwords and bearer tokens are redacted).
- Operations monitoring and failure classification metrics.
- Authentication monitoring and failed login tracking.
- Error report resolution, single deletion, and bulk clearing.
- Real-time diagnostic probes for all 6 infrastructure subsystems.
- Console scheduler commands (`monitoring:heartbeat` and `monitoring:prune-logs`).
