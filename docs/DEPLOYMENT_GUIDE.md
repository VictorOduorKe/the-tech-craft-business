# Production Deployment Guide — cPanel Shared Hosting

## 1. Hosting Environment Specifications

- **Deployment Target:** cPanel Shared Hosting
- **Subdomain:** `business.thetechcraft.co.ke`
- **Application Directory:** `/home2/thetechcraft/business.thetechcraft.co.ke` (outside `public_html`)
- **Document Root:** `/home2/thetechcraft/public_html/business` (symlinked or mapped to application's `public/` directory)
- **PHP Version:** PHP 8.2 or 8.4 with `pdo_mysql`, `mbstring`, `dom`, `xml`, `curl`, `zip`, `fileinfo` extensions enabled.

## 2. Directory Structure on Server

```
/home2/thetechcraft/
├── secrets/
│   └── business.env              # Production secrets (chmod 600)
├── business.thetechcraft.co.ke/  # Application root (git clone)
│   ├── app/
│   ├── bootstrap/
│   ├── config/
│   ├── database/
│   ├── public/                   # Web assets
│   ├── storage/
│   └── vendor/
└── public_html/
    └── business -> /home2/thetechcraft/business.thetechcraft.co.ke/public
```

## 3. Step-by-Step Deployment Procedure

### Step 1: Subdomain Setup in cPanel
1. In cPanel > Subdomains, create `business.thetechcraft.co.ke`.
2. Set the Document Root to `public_html/business` (or directly point subdomain to `business.thetechcraft.co.ke/public` if cPanel allows pointing outside `public_html`).

### Step 2: Secret Configuration
1. Create `/home2/thetechcraft/secrets/business.env`:
   ```bash
   chmod 600 /home2/thetechcraft/secrets/business.env
   ```
2. Populate the production MySQL database credentials, SMTP details, `APP_KEY`, and set `APP_DEBUG=false`, `APP_ENV=production`.

### Step 3: Application Deployment
1. Pull the codebase into `/home2/thetechcraft/business.thetechcraft.co.ke`.
2. Verify no root `.env`, `.env.local`, or `.env.production` files exist in application root (bootstrap will reject them).
3. Run Composer in production mode:
   ```bash
   composer install --no-dev --optimize-autoloader
   ```
4. Verify database connection and driver compliance before running migrations:
   ```bash
   php artisan db:diagnostic
   ```
5. Run database migrations safely (never use `migrate:fresh`):
   ```bash
   php artisan migrate --force
   ```
6. Seed essential system tables and initial Super Admin if initial setup:
   ```bash
   php artisan db:seed --class=DatabaseSeeder --force
   php artisan db:seed --class=ContentSeeder --force
   ```
7. Configuration Caching Lifecycle:
   Always clear any stale cache before rebuilding:
   ```bash
   php artisan config:clear
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
8. Post-caching Verification:
   Confirm that the cached configuration accurately maintains MySQL connection:
   ```bash
   php artisan db:diagnostic
   ```
9. Create storage symlink:
   ```bash
   php artisan storage:link
   ```

### Step 4: Storage Permissions
Ensure appropriate write permissions for the web server user:
```bash
chmod -R 775 storage bootstrap/cache
```

### Step 5: HTTPS & SSL
Enable Let's Encrypt / AutoSSL for `business.thetechcraft.co.ke` in cPanel SSL/TLS Manager.


### Step 6: Collaboration Lifecycle & Security Initialization
1. **Default Collaboration Status**:
   - The public collaborator application endpoint (`/network/apply/collaborator`) is initialized in **CLOSED** state out-of-the-box.
   - Applications must remain closed until an authorized administrator logs into `/admin/collaboration` to set the target collaborator capacity and explicitly clicks **Open Applications**.
2. **Security & Alert Verification**:
   - Verify rate limiting is operational on authentication routes (5 failed attempts / 15 minutes).
   - Ensure the mail driver (`MAIL_MAILER=smtp` or configured relay) delivers administrator alert emails (`SecurityAlertMail`) on threshold events.
   - Access `/admin/security` to verify security event logging and triage workflows.
