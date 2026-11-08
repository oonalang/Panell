# SHAI Panel repair release

Date: 2026-11-08

## Fixed

- Post-login dashboard no longer calls `mysqli_query()` with an uninitialized
  `conn.php` handle. Statistics use CodeIgniter's configured database
  connection, and unavailable statistics fall back to zero with a server log.
- Dashboard history safely handles rows with missing separators, empty fields,
  or null timestamps instead of throwing during rendering.
- Keys DataTables no longer overrides DataTables' own AJAX success callback,
  which caused the page to remain on "Processing...". The page now uses the
  `xhr.dt` event for visible failures and clears the loading state.
- `/keys/api` returns a valid DataTables envelope (`draw`, `recordsTotal`,
  `recordsFiltered`, `data`) and a JSON 401 for an expired session.
- Keys edit/reset links now use the configured `site_url()` base instead of
  `window.location.origin`, so they remain correct behind a path or proxy.
- Production base URL is `https://shaii.x10.mx/`; allowed hostnames and secure
  session cookies are configured for HTTPS.
- Restored the missing `public/assets/css/shai.css` and synchronized public
  asset copies for the `public/` document-root layout.
- Legacy library upload moved from the public root `upload.php` script to an
  authenticated `file_upload.php` controller action. The new endpoint requires
  owner/admin access and CSRF, validates the `.so` filename, size, and ELF
  header, atomically replaces the same path, restores the previous file on
  failure, and leaves the loader catalog untouched.
- Mobile table and contrast rules: responsive scroll containers, non-wrapping
  headings, readable badges/status values, and full-width DataTables search
  controls. Admin user role/status colors no longer use dark inline text.
- Public `.htaccess` denies dotfiles and `.env`, SQL, log, INI, and backup
  files, and redirects `www` requests to the HTTPS canonical host.

## Verification performed locally

- PHP syntax checks passed for every modified PHP file.
- `php spark routes` booted successfully.
- Valid login reached `/dashboard` with HTTP 200; invalid login redirected with
  a specific error message.
- Dashboard rendered with available data, malformed history, and no active
  expiration without a Whoops page.
- `/keys` rendered; `/keys/api?draw=3...` returned valid JSON with all required
  DataTables keys.
- Authenticated `.so` upload succeeded; a second upload of the same filename
  replaced the same path; an invalid file left the previous file unchanged.
- Reseller access to the library manager was redirected; the loader catalog
  decoded to the expected Base64 JSON payload.

## Live-host items still requiring access

- Production PHP error log / `writable/logs/` and MySQL runtime behavior cannot
  be inspected from this workspace.
- The live database was not modified, migrated, or copied.
- Mobile rendering was not visually inspected on the live host.
