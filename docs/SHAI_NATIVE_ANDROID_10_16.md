# SHAI panel / native launcher compatibility — December 2026

This migration updates the source trees in `oonalang/NPC` branches NOIR, LITE,
SHAICOM, SHAISIM, SHAICOMOPT and SHAICOMOPT-LAUNCHER.

## What the panel serves

- Native authorization: `POST https://shaii.x10.mx/connect`.
- Catalog: `GET https://shaii.x10.mx/loader/catalog`.
- The catalog wire format is **Base64-encoded JSON** with `META` and `DATA`.
- The native libraries request `protocol=2`, `game=CODMGR`, `build=1`,
  `user_key`, `serial` and a nonce; they require a signed `payload` and `sig`
  response, not the old unsigned `token` and `rng` response.
- Existing (unsigned) clients remain on the old legacy route behavior.
- The catalog entries for these clients must have:
  `TYPE=CODMGR`, `ARCH=64bit`, `URL=https://shaii.x10.mx/connect`.
- Set `STATUS=ACTIVE` to publish; `MAINTENANCE` displays but is unavailable.
  `DISABLED` is omitted by the panel.
- Name Lite entries with "LITE"; the standalone Lite launcher selects
  this entry automatically. The multi-edition launchers display all applicable
  entries, preserving each edition's existing UI.

## Essential server setup

1. Back up the panel database, private signing keys and `.env`.
2. Deploy the latest `Panell` source and run
   `sql/loader_catalog_integrity_migration.sql` on existing installations.
   For a fresh installation use `sql/loader_catalog_migration.sql`.
   The integrity migration is additive and preserves existing keys.
3. The exact private PEM signing key associated with the public key compiled
   into the current native libraries must be configured outside the web root.
   Set `SHAI_V2_PRIVATE_KEY_PATH` in the panel's environment to its absolute
   server path (for example `/home/<host-user>/private/license.pem`).
   NEVER publish the PEM file, commit it or embed it in the APK/native library.
   The PHP server checks the key ID before issuing leases.
4. Ensure `app.baseURL` is `https://shaii.x10.mx/`, and both mysqli
   `conn.php` and CodeIgniter `.env` use the same database.
5. In `/admin/loader-catalog` create one entry per edition. Use an HTTPS
   direct download URL, the exact license game type and a corresponding
   `keys_code.game` value.
6. Prefer supplying the **SHA-256 of the exact uploaded .so file** and its
   exact byte length. Example on a local machine:
   `sha256sum libexample.so` and `stat -c%s libexample.so`.
   Without SHA-256 the launcher can only validate ELF64/AArch64 format and
   HTTPS transport; it cannot authenticate the downloaded binary.
7. Deploy the rebuilt APK/native libraries. Changes to GitHub do not update
   binaries already installed on a phone or deployed PHP files on the host.

## Android 10–16

- The EGL hook now checks xhook registration and tries libEGL as a fallback
  if the Unity import path has no original trampoline.
- The build already requests 16 KiB linker page alignment but the actual
  `libnets.so` and all loaded native libraries must be rebuilt and inspected.
- Test the exact packaged ELF: `readelf -lW path/to/libnets.so`.
  Every LOAD alignment should support 16 KiB devices.
- Android 16 imposes SELinux restrictions on executable code loaded from
  writable app-private data. `System.load(getFilesDir()/...so)` may fail even
  if the download and ELF checks succeed. Moving the executable to a different
  writable directory or changing mode bits is not a verified workaround.
  A fully supported redesign would package verified native code in APK native
  library locations at install/update time.
- No Android SDK/NDK compilation, 16 KiB device test, real panel live test or
  in-game overlay test was performed as part of this source update.

## Failures to distinguish

- "No editions published": wrong catalog TYPE/ARCH, empty catalog, wrong NAME
  for Lite, or disabled entries.
- TLS failure / HTTP failure: host, certificate, redirects, PHP routing or CDN.
- "Signed licensing unavailable": missing signing private PEM or mismatching
  client key ID on the deployed panel.
- "License response verification failed": wrong key pair, field shape,
  nonce or timestamp; do not disable signature verification.
- "Unable to launch" with a native linker detail: incompatible ELF, SELinux,
  missing symbols/libraries, page alignment or runtime initialization.
- EGL hook unavailable: rendering entry point differs; compare the actual
  Unity binary and loaded libraries instead of guessing game offsets.

All game-specific offsets, existing menus, and unrelated feature hooks were
left in place. The EGL fallback and network changes remain device-unverified.
