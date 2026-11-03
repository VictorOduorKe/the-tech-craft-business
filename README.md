# TheTechCraft Corporate Website & Collaboration Management Platform

A high-performance, modular Laravel monolith engineered for **TheTechCraft** (`business.thetechcraft.co.ke`). Rendered strictly with semantic Laravel Blade templates, lightweight CSS custom properties, and vanilla JavaScript (zero frontend framework bloat: strictly NO React, Vue, Next.js, or Inertia.js).

---

## 1. System Requirements & Architecture

- **Runtime:** PHP 8.4 CLI with standard extensions (`dom`, `xml`, `mbstring`, `pdo_mysql`, `curl`, `openssl`).
- **Framework:** Laravel 12.x Monolith.
- **Database:** MariaDB 11.x / MySQL 8.x via Eloquent ORM with foreign keys, indexes, and soft deletes.
- **Environment Management:** Single secret file architecture located exclusively at `secrets/business.env` with **no `.env` fallback**.
- **Visual Design:** Authoritative brand hero composition preserved across all viewports (dark navy blue panel, curved boundary, architectural building photograph, geometric background, orange accent `#E97926`, and circular monogram brand mark).

---

## 2. Core Capabilities & Workflows

1. **Public Website (14 Semantic Pages):**
   - Homepage (`/`) with dynamic practice areas, case studies, verified client endorsements, and leadership articles.
   - Solutions Directory (`/solutions`) and detailed practice area dossiers (`/solutions/{slug}`).
   - Project Portfolio (`/projects`) and comprehensive case study breakdowns (`/projects/{slug}`).
   - About Us (`/about`) detailing company background, engineering philosophy, and capabilities.
   - Our Network (`/network`) with public technical specialist roster and verified partner directory.
   - Application forms: Collaborator Application (`/network/apply/collaborator`) and Partner Application (`/network/apply/partner`).
   - Articles & Insights (`/insights`) and long-form thought leadership dossiers (`/insights/{slug}`).
   - Contact & Inquiries (`/contact`) and client self-service status tracker (`/inquiries/status`).
   - Corporate Legal: Privacy Policy (`/privacy`) and Terms of Service (`/terms`).
2. **Administrative Operations Portal (`/admin/...`):**
   - **Content Management System (CMS):** Full CRUD for Services, Projects, Testimonials, Articles, Hero Typography, and Corporate Social Links.
   - **Client Inquiries Pipeline:** Funnel stage tracking (`new` &rarr; `under_review` &rarr; `contacted` &rarr; `in_discussion` &rarr; `proposal_sent` &rarr; `converted` &rarr; `closed`), internal team notes thread, and 1-click conversion to Client & Project records.
   - **Network Applications & Roster:** Review specialist and partner applications, issue single-use cryptographic invitation tokens (`/invitation/{token}`), and manage directory visibility.
   - **Project Assignments & Documentation:** Assign engineers and partners to engagements, upload private documents (PDF, DOCX, ZIP, images up to 20MB), and monitor delivery milestones.
   - **Super Admin Diagnostics & Error Telemetry:** Real-time capture and deduplication of frontend JavaScript runtime errors and backend server exceptions, with stack trace inspection and resolution controls.
   - **Super Admin Access Control:** User role management (`super_admin`, `admin`, `collaborator`, `partner`) with self-suspension safeguards.
3. **Collaborator Self-Service Portal (`/collaborator/...`):**
   - Dashboard with assignment metrics and active project workspaces.
   - Profile & Skills management with real-time availability status (`available`, `busy`, `not_available`).
   - Project workspaces with milestone progress reporting (`ProjectUpdate`).
4. **Partner Consortium Portal (`/partner/...`):**
   - Joint venture initiatives overview.
   - Organization legal profile and corporate capabilities management.
   - Multi-tenant isolated project views.
5. **SEO & Telemetry:**
   - Dynamic `sitemap.xml` listing static pages and live database-driven services, projects, and articles with Atom timestamps.
   - Dynamic and static `robots.txt` disallowing private administrative/portal paths.
   - Schema.org JSON-LD Corporation structured data.
   - OpenGraph and Twitter Cards metadata.

---

## 3. Local Setup & Installation

### Step 1: Clone and Dependencies
```bash
git clone <repository_url> the-tech-craft-business
cd the-tech-craft-business
composer install
```

### Step 2: Environment Configuration
Copy the template configuration into the `secrets/` directory:
```bash
cp secrets/business.env.example secrets/business.env
php artisan key:generate
```
*Note: The application loads exclusively from `secrets/business.env`. Never create a root `.env` file.*

### Step 3: Database & Baseline Seeding
Configure your MariaDB/MySQL credentials in `secrets/business.env`, then run migrations and seed baseline data:
```bash
php artisan migrate --seed
```

### Step 4: Start Development Server
```bash
php artisan serve
```
Access the application at `http://127.0.0.1:8000`.

---

## 4. Default Seeded Accounts

| Role | Email | Password | Portal Entry |
| :--- | :--- | :--- | :--- |
| **Super Administrator** | `superadmin@thetechcraft.co.ke` | `SuperAdmin123!` | `/admin/dashboard` |
| **Operations Admin** | `admin@thetechcraft.co.ke` | `AdminPass123!` | `/admin/dashboard` |
| **Technical Collaborator** | `collaborator@thetechcraft.co.ke` | `CollabPass123!` | `/collaborator/dashboard` |
| **Business Partner** | `partner@thetechcraft.co.ke` | `PartnerPass123!` | `/partner/dashboard` |

---

## 5. Automated Verification & Testing

Execute the comprehensive PHPUnit test suite:
```bash
php artisan test
```

**Test Suite Coverage Summary:**
- 10 test suites covering Unit, Authentication, CMS, Inquiries, Network Workflows, Diagnostics, Attachments, SEO, Telemetry, and Defensive Security.
- **49 automated tests passing with 315 assertions (100% pass rate).**

---

## 6. Comprehensive Technical Documentation

Complete architectural documentation is maintained under the `docs/` directory:
- [docs/README.md](docs/README.md) — Documentation index and engineering directory.
- [docs/PROJECT_ARCHITECTURE.md](docs/PROJECT_ARCHITECTURE.md) — Monolith system architecture, security layers, and data flow.
- [docs/DATABASE_SCHEMA.md](docs/DATABASE_SCHEMA.md) — Complete ER diagrams, table schemas, foreign keys, and indexes.
- [docs/DEVELOPMENT_MILESTONES.md](docs/DEVELOPMENT_MILESTONES.md) — Lifecycle tracking across Milestones 0 through 10.
- [docs/SECURITY_GUIDELINES.md](docs/SECURITY_GUIDELINES.md) — Defensive headers, CSRF, RBAC, tenant isolation, and sanitization protocols.
- [docs/TESTING_STRATEGY.md](docs/TESTING_STRATEGY.md) — Automated testing matrix and verification protocols.
- [docs/RESPONSIVE_TESTING.md](docs/RESPONSIVE_TESTING.md) — Viewport breakdown and headless Chromium responsive evidence.
- [docs/DEPLOYMENT_GUIDE.md](docs/DEPLOYMENT_GUIDE.md) — Production cPanel / Linux Apache / Nginx deployment manual.
- [docs/ADMIN_GUIDE.md](docs/ADMIN_GUIDE.md) — Operations manual for administrators and network managers.
- [docs/API_AND_ROUTES.md](docs/API_AND_ROUTES.md) — Full routing table and API contracts.
- [docs/CHANGELOG.md](docs/CHANGELOG.md) — Detailed chronological release changelog.
- [docs/progress/COMPLETED_TASKS.md](docs/progress/COMPLETED_TASKS.md) — Exhaustive checklist of all completed tasks.
- [docs/progress/PENDING_TASKS.md](docs/progress/PENDING_TASKS.md) — Status overview and post-launch backlog.
- [docs/progress/KNOWN_ISSUES.md](docs/progress/KNOWN_ISSUES.md) — Root causes and architectural resolutions.
- [docs/progress/TEST_RESULTS.md](docs/progress/TEST_RESULTS.md) — Automated test suite execution reports.
