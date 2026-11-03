# Changelog

All notable changes to TheTechCraft Corporate Website & Collaboration Management Platform will be documented in this file.

---

## [1.0.0] — 2026-11-02

### Added
- **Foundational Architecture:**
  - Configured single environment file loader pointing to `secrets/business.env` with no `.env` fallback.
  - Bundled Debian PHP 8.4 XML/DOM extensions (`dom.so`, `xml.so`, `simplexml.so`, etc.) into `storage/php-extensions/` with automatic scan configuration in `artisan`.
  - Configured MariaDB server communication over local unix socket `/tmp/mysql.sock` for development and testing.
- **Security & Authorization:**
  - Typed PHP 8.4 enums: `UserRole` (`SUPER_ADMIN`, `ADMIN`, `COLLABORATOR`, `PARTNER`) and `UserStatus` (`ACTIVE`, `SUSPENDED`, `PENDING_INVITATION`).
  - Strict middleware guards: `EnsureUserHasRole`, `EnsureAccountIsActive`, and `SecurityHeaders` (CSP, nosniff, SAMEORIGIN, strict referrer policy).
  - Full authentication workflow with login rate limiting (5 attempts per minute), session regeneration, and cryptographic single-use invitation tokens (`/invitation/{token}`).
  - Audit logging system (`ActivityLog` model & `activity_logs` table) tracking all critical operations.
- **Design System & Controlled Icons:**
  - Preserved authentic brand hero composition: curved navy blue left panel, geometric subtle background, architectural photography, orange accent `#E97926`, and circular monogram logo.
  - Controlled SVG icon service (`IconCatalogue`) with 30+ Material Design symbols and Blade component `<x-icon>`.
  - Comprehensive responsive styling (`public/styles.css`) utilizing CSS custom properties, responsive typography, and mobile disclosure navigation.
- **Public Website (14 Semantic Pages):**
  - Homepage (`/`) with dynamic practice areas, case studies, verified client endorsements, and leadership articles.
  - Solutions Index (`/solutions`) and detailed practice area dossiers (`/solutions/{slug}`).
  - Projects Index (`/projects`) and comprehensive case study breakdowns (`/projects/{slug}`).
  - About Us (`/about`) detailing company background, engineering philosophy, and capabilities.
  - Our Network (`/network`) with public technical specialist roster and verified partner directory.
  - Application forms: Collaborator Application (`/network/apply/collaborator`) and Partner Application (`/network/apply/partner`).
  - Articles & Insights (`/insights`) and long-form thought leadership dossiers (`/insights/{slug}`).
  - Contact & Inquiries (`/contact`) and client self-service status tracker (`/inquiries/status`).
  - Corporate Legal: Privacy Policy (`/privacy`) and Terms of Service (`/terms`).
- **Content Management System (CMS):**
  - Full administrative CRUD interfaces for Services, Projects, Testimonials, Articles, and Brand Settings.
  - Dynamic hero composition editor (badge, headline, subheadline, CTA buttons).
  - Corporate social links manager with real-time toggle.
- **Client Inquiries & Business Pipeline:**
  - Inquiries pipeline console with funnel stage filtering (`new`, `under_review`, `contacted`, `in_discussion`, `proposal_sent`, `converted`, `closed`).
  - Internal team collaboration notes thread (`InquiryNote`).
  - 1-click conversion engine transforming inbound inquiries directly into `Client` and `Project` records.
- **Collaborator & Partner Network:**
  - Application review console with single-use invitation link generation.
  - Collaborator Self-Service Portal (`/collaborator/dashboard`, `/collaborator/profile`, `/collaborator/projects`) with availability toggles and project milestone progress submission.
  - Partner Self-Service Portal (`/partner/dashboard`, `/partner/profile`, `/partner/projects`) for joint venture visibility.
  - Strict tenant and multi-role isolation (HTTP 403 enforcement).
- **Project Management & Secure Attachments:**
  - Project assignment engine linking specialists and partners with role designations.
  - Secure private document upload and streaming download controller with strict tenant authorization.
  - Milestone progress feed (`ProjectUpdate`).
- **Telemetry & Administrative Diagnostics:**
  - Client-side error reporting beacon (`POST /api/telemetry/errors`) with unhandled runtime capture and automatic fingerprint deduplication.
  - Backend server exception interception in `bootstrap/app.php` recording to `error_reports`.
  - Super Admin diagnostics console (`admin/diagnostics/errors`) with stack trace viewing and resolution workflows.
  - Super Admin user administration (`admin/users`) with role elevation and self-suspension safeguards.
- **SEO & Metadata:**
  - Dynamic `sitemap.xml` listing static pages and live database-driven services, projects, and articles with Atom timestamps.
  - Dynamic and static `robots.txt` disallowing private administrative/portal paths.
  - Schema.org JSON-LD Corporation structured data.
  - OpenGraph and Twitter Cards tags.
- **Quality Assurance & Verification:**
  - 49 automated unit, feature, and security tests passing with 315 assertions (100% pass rate).
  - Responsive validation across 320px, 375px, 768px, and 1280px viewports with zero horizontal overflow; screenshots preserved in `docs/evidence/responsive/`.
