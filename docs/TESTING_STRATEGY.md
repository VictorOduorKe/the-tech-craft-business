# Testing Strategy — TheTechCraft Business Platform

## 1. Testing Philosophy

Automated testing is required at every milestone. Every pull request or milestone progression must pass all unit, feature, and security tests without regressions.

## 2. Test Suites

### 2.1 Backend Feature Tests (`tests/Feature/`)
- **Public Website:** Verification that all public routes (Home, Solutions, Projects, About, Network, Contact, Inquiries, Terms, Privacy) respond with HTTP 200 and expected markup.
- **Form Submissions:** Validation rules, positive submission, error messages, and reference code generation for inquiries and applications.
- **Authentication:** Login, logout, session regeneration, rate limiting, and password reset flows.
- **CMS Operations:** CRUD operations on services, projects, testimonials, articles, settings, and social links.
- **Workflow State Machines:** Application review and invitation generation; Inquiry status progression; Project lifecycle transitions.

### 2.2 Security Tests (`tests/Security/`)
- **CSRF Enforcement:** Verification that state-changing routes reject requests missing valid CSRF tokens with HTTP 419.
- **XSS Sanitization:** Validation that script tags injected in form inputs (e.g. `<script>alert(1)</script>`) are properly sanitized or escaped.
- **SQL Injection Resistance:** Query verification under SQL injection payloads.
- **Authorization & IDOR Protection:** Verification that collaborators and partners cannot access or mutate records belonging to other users or unassigned projects.
- **Role Escalation Protection:** Verification that unauthorized users cannot alter their role or access super admin endpoints.
- **Private Attachment Access:** Verification that unauthenticated users receive HTTP 401/403 when requesting private documents.

### 2.3 Unit Tests (`tests/Unit/`)
- Utility functions, enum helpers, icon catalogue validators, and reference number generation logic.

## 3. Test Execution Command

Run the complete test suite:
```bash
php artisan test
```
Or with specific suites:
```bash
php artisan test --testsuite=Feature
php artisan test --testsuite=Security
php artisan test --testsuite=Unit
```
