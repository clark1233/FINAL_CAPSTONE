# Campus Resource Exchange (SCC Cebu) — Demo/Capstone Prototype

A PHP + MySQL/MariaDB web prototype for **St. Cecilia’s College (Cebu)** that enables students to share campus resources through **Free, Donate, Reuse, Swap, and Sell** listings, with admin approval/moderation, claim/request coordination, in-app messaging, and notifications.

> **Scope:** For compatibility with the current app, MySQL stores the existing collections as one JSON document in `app_state`. This is a demo/capstone prototype and is not production-hardened.

## Features

- **Public browse**: search, type/category filters, sort, pagination, listing details (description, quantity, meetup, condition, status, price for Sell).
- **Accounts & approval**: registration requires school ID format `SCC-##-########` and a password of at least 8 characters including a number; sign in with email or school ID, with an optional 30-day remembered session. Unique ID/email checks, **admin approval required** before login; roles (`user`/`admin`) and account status controls.
- **Listings**: share resources with rich details and **photo upload** (JPG/PNG/GIF/WEBP) or image URL; owner can edit, hide/activate, mark sold/claimed/completed/reserved, and delete their listings.
- **Requests & coordination**: claim/buy/swap requests per listing, in-app message thread, status updates (accept/decline/cancel/complete). Accepting a request reserves the item and auto-declines other pending requests; completing updates item/request status.
- **Notifications**: in-app notifications for requests/messages/status updates with unread badge and notifications page.
- **Profiles**: edit name/password, upload/remove profile picture.
- **Admin dashboard**: responsive overview with exchange activity charts, CSV reports, category summaries, recent approvals/exchanges, listing moderation (edit/hide/status/delete), user approval/role/status management, and activity log.
- **Security/UX (prototype-level)**: session auth, CSRF tokens on POST actions, basic input validation, file upload checks, and transactional MySQL updates.

## Requirements

- PHP **8.x** with PDO MySQL enabled
- MySQL **5.7+** or MariaDB **10.2.7+**
- A browser (Chrome/Edge/Firefox)

## How to run (Windows / PowerShell)

### Set up MySQL
1. Start MySQL in the XAMPP Control Panel.
2. From the project folder, create the database and table:
   ```powershell
   cmd.exe /c "C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql"
   ```
   Add `-p` after `-u root` if your MySQL account has a password.
3. Import the current records from `data.json`:
   ```powershell
   C:\xampp\php\php.exe database\migrate-json-to-mysql.php
   ```
   The importer refuses to overwrite an existing MySQL app state. It leaves `data.json` unchanged as a backup.

The app defaults to the local XAMPP connection (`127.0.0.1:3306`, database `campus_resource_exchange`, user `root`, no password). Configure `APP_DB_HOST`, `APP_DB_PORT`, `APP_DB_NAME`, `APP_DB_USER`, and `APP_DB_PASSWORD` as environment variables to use different connection settings. Do not put database passwords in source control.

### Option A: PHP built-in server (recommended for demo)
1. Open PowerShell in the project folder:
   ```powershell
   cd C:\xampp\htdocs\waste
   ```
2. Start the server:
   ```powershell
   C:\xampp\php\php.exe -S localhost:8000 -t C:\xampp\htdocs\waste
   ```
3. Open: http://localhost:8000/

### Option B: XAMPP/Apache (subfolder)
1. Place the project under your Apache document root (for this setup: `htdocs\waste`).
2. Start Apache in XAMPP and open: http://localhost/waste/

## Deployment recommendation

For an online thesis demo, use **PHP 8.x shared hosting with cPanel** (or equivalent PHP hosting). This app needs a PHP runtime and writable file storage, so static-site hosting such as GitHub Pages is not suitable.

Before deploying:

1. Confirm the host supports PHP 8.x, HTTPS, and writable application storage.
2. Upload the project and set `BASE_URL` in `config.php` to `''` when served from the domain root, or to the subfolder path (for example, `'/thesis'`).
3. Configure the `APP_DB_*` environment variables and grant the app's MySQL account access only to the application database. Keep `uploads/` writable by PHP.
4. Change the seeded admin password and remove sample data before making the demo public. Keep database and `uploads/` backups.

The app stores a single JSON document in MySQL to preserve existing behavior. For larger or production deployments, migrate the collections to normalized tables and add operational safeguards, backups, and monitoring.

## Demo accounts & flow

- **Admin (seeded):** `admin@campus.test` / `admin123` (School ID: `SCC-00-00000001`)
- **Student registration:** requires a unique ID in format `SCC-##-########` (example format only; each student uses their own ID). New accounts are **pending** until approved by an admin in the Admin dashboard.
- **Suggested demo flow:** register student → admin approves → student signs in → share listing (upload photo) → another student requests/claims and messages → owner accepts/completes → review notifications and admin requests/activity.

The one-time migration imports any existing users, listings, requests, notifications, reports, and activity in `data.json`; it does not delete or modify that file.

## Project structure

- `config.php` — bootstrap, MySQL storage/helpers, auth/CSRF, notifications, normalization
- `database/schema.sql` — database and app-state table
- `database/migrate-json-to-mysql.php` — one-time safe import from `data.json`
- `data.json` — legacy JSON data and migration backup
- `index.php`, `browse.php`, `listing.php`, `operations.php` — core UI and exchange flows
- `signin.php`/`login.php`, `signup.php`/`register.php`, `profile.php` — auth and profile
- `admin.php` — admin dashboard/moderation
- `notifications.php` — in-app notifications
- `share.php` — listing creation handler
- `uploads/profiles/`, `uploads/listings/` — uploaded images
- `style.css`, `js/app.js` — UI styling and client behavior

## Known limitations (prototype)

- **JSON document in MySQL**: collections are stored together in one row for compatibility; this is transactional but not a normalized relational schema.
- **No email services**: no email verification or password reset delivery; the forgot-password link directs users to contact a campus administrator.
- **Limited abuse protection**: no production-grade rate limiting/captcha and only baseline input/upload validation.
- **Simplified workflows**: request/item lifecycle is pragmatic (e.g. accept reserves and auto-declines other pending requests; completion marks sold/claimed) and does not cover disputes, partial quantities, ratings/reputation, or scheduling.
- **Operational concerns**: backups, deployment hardening, audit/compliance, and accessibility/performance tuning are minimal.

## Recommended future work

- Normalize MySQL collections into relational tables with database migrations.
- Add email verification, password reset, stronger auth/rate limiting, and audit trails.
- Expand trust/safety features (ratings, verified history, reporting/disputes) and richer coordination.
- Improve deployment, backups, monitoring, and automated tests.