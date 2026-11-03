# API & Route Architecture — TheTechCraft Business Platform

## 1. Route Grouping Overview

Routes are organized into four security domains:
1. **Public Web Routes**: Public corporate website, inquiry tracking, application submission forms, and dynamic SEO endpoints.
2. **Authentication Routes**: Login, logout, and cryptographic single-use invitation acceptance (`/invitation/{token}`).
3. **Admin Portal Routes**: CMS (Services, Projects, Testimonials, Articles, Settings, Social Links), Business Inquiries Pipeline, Network Applications & Rosters, Project Assignments & Document Management, Error Diagnostics, and User Role Administration (guarded by `auth`, `active`, and `role:super_admin,admin`).
4. **Member Portal Routes**: Collaborator and Partner self-service workspaces, profile curation, and tenant-isolated project workflows (guarded by `auth`, `active`, and role-specific gates).

---

## 2. Route Directory Specification

### 2.1 Public Routes
| Method | URI | Controller Action | Name | Description |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/` | `PublicController@home` | `home` | Corporate homepage with dynamic practice areas, case studies, reviews, insights |
| GET | `/solutions` | `PublicController@solutions` | `solutions.index` | Public solutions directory |
| GET | `/solutions/{slug}` | `PublicController@solutionDetail` | `solutions.show` | Practice area details and deliverables |
| GET | `/projects` | `PublicController@projects` | `projects.index` | Public portfolio |
| GET | `/projects/{slug}` | `PublicController@projectDetail` | `projects.show` | Project case study breakdown |
| GET | `/about` | `PublicController@about` | `about` | Corporate mission, leadership, and company profile |
| GET | `/network` | `PublicController@network` | `network.index` | Collaborator and partner network directory |
| GET | `/network/apply/collaborator` | `PublicController@applyCollaborator` | `network.apply.collaborator` | Technical specialist application form |
| POST | `/network/apply/collaborator` | `PublicController@submitCollaboratorApplication` | `network.apply.collaborator.store` | Submit specialist application |
| GET | `/network/apply/partner` | `PublicController@applyPartner` | `network.apply.partner` | Business partner application form |
| POST | `/network/apply/partner` | `PublicController@submitPartnerApplication` | `network.apply.partner.store` | Submit partner application |
| GET | `/insights` | `PublicController@articles` | `articles.index` | Insights, technology articles, and whitepapers |
| GET | `/insights/{slug}` | `PublicController@articleDetail` | `articles.show` | Individual insight dossier |
| GET | `/contact` | `PublicController@contact` | `contact` | Inquiries submission form |
| POST | `/inquiries` | `PublicController@submitInquiry` | `inquiries.store` | Process inquiry and issue tracking reference |
| GET | `/inquiries/status` | `PublicController@inquiryStatus` | `inquiries.status` | Check inquiry status by reference |
| GET | `/privacy` | `PublicController@privacy` | `privacy` | Corporate privacy policy |
| GET | `/terms` | `PublicController@terms` | `terms` | Terms of service |
| GET | `/sitemap.xml` | `SeoController@sitemap` | `seo.sitemap` | Dynamic XML sitemap |
| GET | `/robots.txt` | `SeoController@robots` | `seo.robots` | Dynamic search engine directives |

---

### 2.2 Authentication Routes
| Method | URI | Controller Action | Name | Description |
| :--- | :--- | :--- | :--- | :--- |
| GET | `/login` | `AuthController@showLogin` | `login` | Operations login portal |
| POST | `/login` | `AuthController@login` | `login.submit` | Authenticate with throttle protection |
| POST | `/logout` | `AuthController@logout` | `logout` | Invalidate session and CSRF tokens |
| GET | `/invitation/{token}` | `AuthController@showInvitation` | `invitation.accept` | Onboarding screen for invited users |
| POST | `/invitation/{token}` | `AuthController@acceptInvitation` | `invitation.submit` | Activate account and set password |

---

### 2.3 Administrative Routes (`/admin/...`)
Guarded by `auth`, `active`, and `role:super_admin,admin`.

#### Content Management System (CMS)
- `GET /admin/services` — `ServiceController@index`
- `GET /admin/services/create` — `ServiceController@create`
- `POST /admin/services` — `ServiceController@store`
- `GET /admin/services/{service}/edit` — `ServiceController@edit`
- `PUT /admin/services/{service}` — `ServiceController@update`
- `DELETE /admin/services/{service}` — `ServiceController@destroy`
- `GET /admin/projects` — `ProjectController@index`
- `GET /admin/projects/create` — `ProjectController@create`
- `POST /admin/projects` — `ProjectController@store`
- `GET /admin/projects/{project}/edit` — `ProjectController@edit`
- `PUT /admin/projects/{project}` — `ProjectController@update`
- `DELETE /admin/projects/{project}` — `ProjectController@destroy`
- `GET /admin/testimonials` — `TestimonialController@index`
- `GET /admin/testimonials/create` — `TestimonialController@create`
- `POST /admin/testimonials` — `TestimonialController@store`
- `GET /admin/testimonials/{testimonial}/edit` — `TestimonialController@edit`
- `PUT /admin/testimonials/{testimonial}` — `TestimonialController@update`
- `DELETE /admin/testimonials/{testimonial}` — `TestimonialController@destroy`
- `GET /admin/articles` — `ArticleController@index`
- `GET /admin/articles/create` — `ArticleController@create`
- `POST /admin/articles` — `ArticleController@store`
- `GET /admin/articles/{article}/edit` — `ArticleController@edit`
- `PUT /admin/articles/{article}` — `ArticleController@update`
- `DELETE /admin/articles/{article}` — `ArticleController@destroy`
- `GET /admin/settings/business` — `SettingController@business`
- `PUT /admin/settings/business` — `SettingController@updateBusiness`
- `GET /admin/settings/social` — `SettingController@social`
- `POST /admin/settings/social` — `SettingController@storeSocial`
- `PUT /admin/settings/social/{socialLink}` — `SettingController@updateSocial`
- `DELETE /admin/settings/social/{socialLink}` — `SettingController@destroySocial`

#### Business Inquiries Pipeline
- `GET /admin/inquiries` — `InquiryController@index`
- `GET /admin/inquiries/{inquiry}` — `InquiryController@show`
- `PUT /admin/inquiries/{inquiry}/status` — `InquiryController@updateStatus`
- `POST /admin/inquiries/{inquiry}/notes` — `InquiryController@addNote`
- `POST /admin/inquiries/{inquiry}/convert` — `InquiryController@convert`

#### Network Applications & Roster Management
- `GET /admin/applications` — `ApplicationController@index`
- `GET /admin/applications/{application}` — `ApplicationController@show`
- `POST /admin/applications/{application}/approve` — `ApplicationController@approve`
- `POST /admin/applications/{application}/reject` — `ApplicationController@reject`
- `GET /admin/collaborators` — `CollaboratorController@index`
- `GET /admin/collaborators/{collaborator}/edit` — `CollaboratorController@edit`
- `PUT /admin/collaborators/{collaborator}` — `CollaboratorController@update`
- `GET /admin/partners` — `PartnerController@index`
- `GET /admin/partners/{partner}/edit` — `PartnerController@edit`
- `PUT /admin/partners/{partner}` — `PartnerController@update`

#### Project Assignments & Secure Attachments
- `POST /admin/projects/{project}/assignments` — `ProjectAssignmentController@store`
- `DELETE /admin/projects/{project}/assignments/{assignment}` — `ProjectAssignmentController@destroy`
- `POST /admin/projects/{project}/attachments` — `ProjectAttachmentController@store`
- `DELETE /admin/projects/{project}/attachments/{attachment}` — `ProjectAttachmentController@destroy`
- `GET /projects/{project}/attachments/{attachment}/download` — `ProjectAttachmentController@download` (guarded by `auth`, `active`, and project membership)

#### Super Admin Diagnostics & Access Control
Guarded by `auth`, `active`, `role:super_admin`:
- `GET /admin/diagnostics/errors` — `DiagnosticsController@errors`
- `PUT /admin/diagnostics/errors/{error}/resolve` — `DiagnosticsController@resolve`
- `DELETE /admin/diagnostics/errors/{error}` — `DiagnosticsController@destroy`
- `POST /admin/diagnostics/errors/clear-resolved` — `DiagnosticsController@clearResolved`
- `GET /admin/users` — `UserController@index`
- `POST /admin/users` — `UserController@store`
- `PUT /admin/users/{user}` — `UserController@update`

---

### 2.4 Collaborator Portal Routes (`/collaborator/...`)
Guarded by `auth`, `active`, `role:collaborator`:
- `GET /collaborator/dashboard` — `CollaboratorPortalController@dashboard`
- `GET /collaborator/profile` — `CollaboratorPortalController@profile`
- `PUT /collaborator/profile` — `CollaboratorPortalController@updateProfile`
- `GET /collaborator/projects` — `CollaboratorPortalController@projects`
- `GET /collaborator/projects/{project}` — `CollaboratorPortalController@projectDetail`
- `POST /collaborator/projects/{project}/updates` — `CollaboratorPortalController@storeProjectUpdate`

---

### 2.5 Business Partner Portal Routes (`/partner/...`)
Guarded by `auth`, `active`, `role:partner`:
- `GET /partner/dashboard` — `PartnerPortalController@dashboard`
- `GET /partner/profile` — `PartnerPortalController@profile`
- `PUT /partner/profile` — `PartnerPortalController@updateProfile`
- `GET /partner/projects` — `PartnerPortalController@projects`
- `GET /partner/projects/{project}` — `PartnerPortalController@projectDetail`

---

### 2.6 Telemetry API (`/api/...`)
| Method | URI | Controller Action | Description |
| :--- | :--- | :--- | :--- |
| POST | `/api/telemetry/errors` | `TelemetryController@reportClientError` | Ingests and deduplicates client JavaScript errors |
