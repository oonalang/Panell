# SHAI Panel — x10Hosting deployment

This release supersedes the older `RELEASE_STATUS.txt` and `START_HERE_SHAI.md`
notes where they disagree.

## Before uploading

1. Back up the live files and database. Do not import
   `sql/panel_fresh_install.sql` over an existing database.
2. Keep the existing database. This repair does not require a schema migration:
   the dashboard, keys API, and library replacement use columns already present
   in the panel schema.
3. Use PHP 8.2 or newer (8.4 recommended) with `mysqli`, `intl`, `mbstring`,
   `curl`, and `fileinfo` enabled.
4. Preserve `vendor/` from this release. Do not replace it with a PHP 7.3-era
   vendor directory.

## Upload layout

Upload the ZIP contents with the project files at the web root, matching the
existing live layout (`index.php`, `app/`, `assets/`, `vendor/`, `Farlight/`).
The root `.htaccess` keeps `app/`, `vendor/`, `writable/`, SQL, and logs private.

If x10Hosting allows changing the document root to `public/`, use that layout
instead. The public asset copies and `public/index.php` are included. In either
layout, `Farlight/` must be writable by PHP for library replacement.

## Configuration

1. Create `.env` in the project root from `.env.example`. Never commit it.
2. Set the real database host, name, user, and password.
3. Set `app.baseURL = 'https://shaii.x10.mx/'`.
4. Keep `app.forceGlobalSecureRequests = true`, `cookie.secure = true`, and
   `cookie.samesite = Lax` for HTTPS.
5. Generate a fresh 32-byte encryption key (Base64) and set
   `encryption.key`. Do not reuse a key from a public archive.
6. Make `writable/logs`, `writable/session`, and `writable/cache` writable.
7. Clear any stale cache and sessions after replacing files.

## Smoke test

1. Open `https://shaii.x10.mx/login`; confirm the SHAI theme and CSS load.
2. Sign in with a real account; confirm `/dashboard` renders without Whoops.
3. Open `/keys`; confirm the loading state ends and rows appear. Check the
   Network response for `/keys/api` includes `draw`, `recordsTotal`,
   `recordsFiltered`, and `data`.
4. As owner/admin, open `/lib`; upload a test `.so`, then upload the same
   filename again and confirm the URL is unchanged and the file content is
   replaced. Confirm the loader catalog at `/loader/catalog` still decodes.
5. Sign in as a reseller and confirm `/lib`, `/admin/manage-users`, and
   `/admin/loader-catalog` remain restricted.
6. Check the mobile view for horizontal table scrolling and readable badges.

## If Whoops returns

Read the first error line in `writable/logs/` or the x10Hosting PHP error log.
Do not enable public debug output. Verify `.env` database values, PHP
extensions, `vendor/`, and directory permissions before changing application
logic.

## Rollback

Restore the backed-up files and `.env`; the database was not changed by this
release. The previous repository commit is retained in Git history.
