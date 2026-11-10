# Invitation-Based Account Activation and Centralized User Management

## 1. Overview & Architectural Principles

TheTechCraft Business platform employs a secure, centralized account onboarding and user administration architecture designed for verified **Business Partners**, **Collaborators**, and **Volunteers**.

### Core Architecture Principles

1. **Single Source of Truth**: All authenticated entities exist within the core `users` table and respect the existing `UserRole` and `UserStatus` enums. No duplicate user tables, separate authentication guards, or fragmented credentials exist.
2. **Invitation-Driven Onboarding**: Public registration is disabled for privileged roles. Applicants must submit an application through the public portal, receive administrative review and approval, and be explicitly invited.
3. **Cryptographic Token Isolation**: Invitation tokens are generated via cryptographically secure pseudo-random number generators (`random_bytes(32)`). **Only the SHA-256 hash (`token_hash`) is stored in the database.** Plain tokens are never persisted or exposed in activity logs.
4. **Self-Chosen Credentials**: Default or temporary passwords are strictly forbidden. Users establish their own strong passwords during invitation acceptance.
5. **Super Admin Sovereign Control**: Super Administrators maintain full operational governance over user lifecycles (Activation, Blocking with audit reason, Unblocking, Admin-initiated Password Resets, Soft-Deletion, and Restoration) with built-in safeguards protecting against self-lockout or orphaned administrative fleets.

---

## 2. Database Architecture & Schema Enhancements

### 2.1 Database Migration: `2026_11_10_000006_create_invitations_and_enhance_users_table.php`

The migration executes two foundational tasks:

#### `users` Table Enhancements
| Column | Type | Nullable | Description |
|---|---|---|---|
| `blocked_at` | `TIMESTAMP` | Yes | Timestamp when user was placed in `blocked` status. |
| `blocked_by` | `BIGINT UNSIGNED` (FK -> `users.id`) | Yes | Foreign key reference to the Super Admin who executed the block. |
| `blocked_reason` | `VARCHAR(500)` | Yes | Mandatory administrative rationale explaining the account block. |
| `last_login_at` | `TIMESTAMP` | Yes | Audit timestamp recorded on successful credential authentication. |

#### `invitations` Table Schema
| Column | Type | Modifiers | Description |
|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | Primary Key, Auto-increment | Primary record identifier. |
| `application_id` | `BIGINT UNSIGNED` | Nullable, Indexed, FK -> `applications.id` (nullOnDelete) | Associated applicant submission. |
| `user_id` | `BIGINT UNSIGNED` | Nullable, Indexed, FK -> `users.id` (nullOnDelete) | Linked user account (if pre-created or on acceptance). |
| `email` | `VARCHAR(255)` | Not Null, Indexed | Target email address for onboarding. |
| `name` | `VARCHAR(255)` | Not Null | Full legal or entity name of the invitee. |
| `category` | `ENUM` | Not Null, Indexed | `partner`, `collaborator`, `volunteer`. |
| `token_hash` | `CHAR(64)` | Not Null, Unique, Indexed | SHA-256 hash of the 64-character hex invitation token. |
| `status` | `ENUM` | Not Null, Indexed | `pending`, `accepted`, `expired`, `revoked`. Default: `pending`. |
| `invited_by` | `BIGINT UNSIGNED` | Nullable, FK -> `users.id` (nullOnDelete) | Administrator who authorized the invitation. |
| `expires_at` | `TIMESTAMP` | Not Null, Indexed | Expiration time (defaults to 72 hours from issuance). |
| `accepted_at` | `TIMESTAMP` | Nullable | Timestamp when invitation was successfully activated. |
| `revoked_at` | `TIMESTAMP` | Nullable | Timestamp when invitation was cancelled by administrator. |
| `metadata` | `JSON` | Nullable | Audited metadata (e.g. application details, bulk batch IDs). |
| `created_at` / `updated_at` | `TIMESTAMP` | Default Laravel timestamps | Record lifecycle timestamps. |

---

## 3. Enums and State Machines

### 3.1 `UserRole` (`app/Enums/UserRole.php`)
- `SUPER_ADMIN = 'super_admin'`
- `ADMIN = 'admin'`
- `COLLABORATOR = 'collaborator'`
- `PARTNER = 'partner'`
- `VOLUNTEER = 'volunteer'`

### 3.2 `UserStatus` (`app/Enums/UserStatus.php`)
- `ACTIVE = 'active'`
- `SUSPENDED = 'suspended'`
- `BLOCKED = 'blocked'`
- `PENDING_INVITATION = 'pending_invitation'`

Helper methods:
- `User::isBlocked()`: returns `true` if `status === UserStatus::BLOCKED` or `blocked_at !== null`.
- `User::isSuperAdmin()`: returns `true` if `role === UserRole::SUPER_ADMIN`.
- `User::isVolunteer()`: returns `true` if `role === UserRole::VOLUNTEER`.

### 3.3 `InvitationStatus` (`app/Enums/InvitationStatus.php`)
- `PENDING = 'pending'` — Issued, awaiting user action within 72h window.
- `ACCEPTED = 'accepted'` — Account created/activated and password set.
- `EXPIRED = 'expired'` — Surpassed 72h validity without acceptance.
- `REVOKED = 'revoked'` — Invalidated by administrative command prior to use.

---

## 4. Invitation Lifecycle & Service Layer

The `InvitationService` (`app/Services/InvitationService.php`) encapsulates all invitation domain logic:

```mermaid
flowchart TD
    A[Approved Application] -->|Single or Bulk Invitation| B(Generate Cryptographic Token)
    B -->|SHA-256 Hash| C[(Store in DB `token_hash`)]
    B -->|Plain Token| D[Dispatch AccountInvitationMail]
    D -->|User clicks link| E{Validate Token & Expiration}
    E -->|Valid & < 72h| F[Render Password Creation Form]
    E -->|Expired / Revoked / Used| G[Render Error / Re-invite Notice]
    F -->|Submit Password| H[Update User Status: ACTIVE]
    H -->|Mark Invitation ACCEPTED| I[Authenticate & Redirect to Portal]
```

### Key Operations
1. **`createAndSendInvitation(Application $app, ?User $admin)`**:
   - Validates that application is in `approved` status.
   - Generates 64-hex-char token via `bin2hex(random_bytes(32))`.
   - Computes SHA-256 `hash('sha256', $plainToken)`.
   - Provisions or retrieves user record in `pending_invitation` status.
   - Saves `Invitation` with 72h expiry.
   - Sends branded `AccountInvitationMail`.
   - Records sanitized audit log (`auth.invitation_sent`).
2. **`sendBulkInvitations(array $applicationIds, ?User $admin)`**:
   - Loops over array of approved applications within a transactional boundary.
   - Returns structured counts: `sent_count`, `skipped_count`, `errors`.
3. **`resendInvitation(Invitation $invite, ?User $admin)`**:
   - Marks existing pending invitation as `revoked`.
   - Issues fresh cryptographic token and resets expiration to 72 hours.
   - Dispatches updated email notice.
4. **`revokeInvitation(Invitation $invite, ?User $admin)`**:
   - Transitions status to `revoked` and timestamps `revoked_at`.
   - Prevents token from ever activating an account.
5. **`acceptInvitation(string $plainToken, string $password)`**:
   - Hashes incoming token and queries active, non-expired invitation.
   - Updates target user's password (`Hash::make($password)`), sets email as verified, changes status to `ACTIVE`.
   - Marks invitation as `ACCEPTED` with `accepted_at = now()`.
   - If user is partner or collaborator, syncs/creates associated profile.

---

## 5. Super Admin Centralized User Management

The User Management module (`/admin/users`) is restricted to the **Super Admin** role via `middleware('role:super_admin')`.

### 5.1 Searchable & Filterable User Directory (`/admin/users`)
- **Search**: Matches full-text name, email, or user ID.
- **Role Filter**: Multi-select filtering across Super Admin, Admin, Collaborator, Partner, Volunteer.
- **Status Filter**: Active, Blocked, Suspended, Pending Invitation.
- **Verification Filter**: Verified vs Unverified email.
- **Trash Filter**: Active accounts vs Soft-deleted accounts.
- **Real-Time Counters**: High-level statistical cards for Total Users, Active Accounts, Blocked Accounts, and Pending Invitations.

### 5.2 User Details Interface (`/admin/users/{user}`)
A dedicated overview displaying:
- Complete user profile and administrative role.
- Associated portal links (Partner Profile, Collaborator Profile).
- Account status banner (showing reason and blocking administrator if blocked).
- Security and authentication audit history (`last_login_at`, email verified timestamp, password last updated).
- Complete invitation audit history tied to the user's email.
- Lifecycle action buttons (Activate, Block Modal, Unblock, Reset Password, Soft Delete, Restore).

### 5.3 Administrative Actions & Security Safeguards

| Action | Route | Controller Method | Rules & Protections |
|---|---|---|---|
| **Activate** | `POST /admin/users/{user}/activate` | `activate()` | Unblocks user, sets status to `active`, clears block metadata. |
| **Block** | `POST /admin/users/{user}/block` | `block()` | Requires non-empty reason (`min:5, max:500`). Revokes `remember_token`. User's active session is logged out immediately on next request. Dispatches `AccountBlockedMail`. |
| **Unblock** | `POST /admin/users/{user}/unblock` | `unblock()` | Re-activates account, clears `blocked_reason`, dispatches `AccountUnblockedMail`. |
| **Admin Password Reset** | `POST /admin/users/{user}/reset-password` | `resetPassword()` | Generates standard Laravel password reset token. Emails link directly to user (`AdminPasswordResetMail`). No plaintext passwords generated. |
| **Soft Delete** | `DELETE /admin/users/{user}` | `destroy()` | Sets `deleted_at`. Cannot delete self. Cannot delete final active Super Admin. |
| **Restore** | `POST /admin/users/{id}/restore` | `restore()` | Restores soft-deleted account from trash. |

### 5.4 Self-Lockout & Fleet Safeguards
- **Final Super Admin Protection**: System counts active Super Admins (`User::where('role', 'super_admin')->where('status', 'active')->count()`). If count <= 1, demoting, deleting, or blocking that final Super Admin is blocked with a validation error.
- **Self-Modification Protection**: Super Admins cannot block, suspend, delete, or demote their own user account while logged in.
- **Privilege Separation**: Ordinary `admin` and `collaborator` roles receive `403 Forbidden` if attempting to reach any `/admin/users*` routes or elevate their privileges.

---

## 6. Email Notifications & Public Interfaces

### 6.1 Branded Notification Templates
- `AccountInvitationMail`: Warm welcome, explanation of approved application, prominent CTA button leading to `/accept-invitation/{token}`, and notice of 72h expiry.
- `AccountBlockedMail`: Professional administrative notification specifying the reason for account restriction and administrative support contact instructions.
- `AccountUnblockedMail`: Notification confirming account restoration with direct login link.
- `AdminPasswordResetMail`: Security alert with single-use password creation link.

### 6.2 Public Invitation Acceptance (`/accept-invitation/{token}`)
- Modern, responsive Blade template (`resources/views/auth/invitation.blade.php`).
- Displays invitee name, verified email, and designated role.
- Password input with confirmation, real-time client-side strength indicator, and eye-icon show/hide toggles.
- Automatic rate limiting (`throttle:invitations`) to mitigate brute-force guessing.

---

## 7. Verification & Automated Test Suite

A comprehensive automated test suite (`tests/Feature/Admin/InvitationAndUserManagementTest.php`) verifies all 17 critical workflows:

```bash
php artisan test tests/Feature/Admin/InvitationAndUserManagementTest.php
```

### Verified Test Matrix
1. `test_approved_partner_collaborator_and_volunteer_can_receive_invitation` — PASS
2. `test_unapproved_applications_cannot_receive_invitations` — PASS
3. `test_bulk_invitations_issue_successfully` — PASS
4. `test_resending_invitation_invalidates_previous_token` — PASS
5. `test_revoking_invitation_prevents_activation` — PASS
6. `test_expired_invitation_cannot_activate` — PASS
7. `test_applicant_can_activate_account_and_set_password` — PASS
8. `test_existing_verified_account_password_is_not_overwritten_on_invitation_acceptance` — PASS
9. `test_super_admin_can_view_user_directory_and_details` — PASS
10. `test_super_admin_can_block_and_unblock_user` — PASS
11. `test_super_admin_can_initiate_password_reset` — PASS
12. `test_super_admin_can_soft_delete_and_restore_user` — PASS
13. `test_final_super_admin_cannot_be_blocked_or_deleted` — PASS
14. `test_ordinary_admins_and_collaborators_cannot_manage_super_admins` — PASS
15. `test_administrators_cannot_elevate_own_role` — PASS
16. `test_blocked_user_in_active_session_is_immediately_logged_out` — PASS
17. `test_sensitive_tokens_and_passwords_are_redacted_from_activity_logs` — PASS

### Full Admin Test Suite Regression Check
```bash
php artisan test tests/Feature/Admin/
# Tests: 72 passed (435 assertions)
```
- `DedicatedEditFormsTest`: 9 passed
- `InvitationAndUserManagementTest`: 17 passed
- `ManagedIconTest`: 11 passed
- `ManagedLinkTest`: 11 passed
- `ProjectExternalLinksTest`: 13 passed
- `SystemAnalyticsAndMonitoringTest`: 11 passed
