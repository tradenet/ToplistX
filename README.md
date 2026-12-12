# ToplistX

http://www.unofficialjmbsupport.com/

## PHP Version Requirements

**Minimum Required PHP Version: 8.2**

This codebase has been migrated to PHP 8.2 with full support for modern PHP features and best practices. All deprecated functions and MySQL extensions have been replaced with MySQLi prepared statements for enhanced security and compatibility.

### Migration Details

- ✅ Migrated from PHP 5.6 to PHP 8.2
- ✅ Replaced all deprecated `mysql_*` functions with MySQLi
- ✅ Implemented prepared statements for SQL injection protection
- ✅ Added strict parameter and return type hints
- ✅ Updated class constructors to modern PHP syntax
- ✅ Added visibility modifiers to all class properties
- ✅ Removed deprecated PHP functions and constants
- ✅ Fixed undefined array key notices in critical entrypoints
  - Added safe `$_REQUEST` key defaults in installer, public rating/comment handlers, admin interfaces, and utility scripts
  - Implemented `Request()` helper function for guarded access to `$_REQUEST` globals

### Recent Updates (PHP 8.2 Hardening)

This repository now includes comprehensive fixes for PHP 8.2's stricter undefined array key handling:

- **Public Entrypoints**: rate.php, out.php
- **Admin Handlers**: admin/ajax.php, admin/index.php
- **Utilities**: mysql-change.php, arp-convert.php, arphp-convert.php
- **Core Library**: Request() helper added to includes/common.php for safe $_REQUEST access

All changes use null-coalescing operator (`??`) to provide sensible defaults, ensuring zero undefined index notices in PHP 8.2 strict mode.

## Upgrading: Security Phase 1

See `SECURITY-PLAN.md` for the full list. Things to know when you update a live site:

- **Log in again.** Existing control-panel and account sessions stop working. Control-panel sessions now end after 4 hours without activity, or 7 days after login.
- **Passwords.** Passwords are stored with `password_hash()`. Old SHA-1 passwords still work and are converted at the next login. The password columns are widened to `VARCHAR(255)` automatically; the database user needs `ALTER` permission the first time.
- **Login lockout.** After 10 failed logins from one IP address in 15 minutes, that address must wait 15 minutes. The lockout records are kept in `data/login_failures/`.
- **`dig` is no longer used.** Name-server blacklist checks use PHP's DNS functions. Delete any `$C['dig']` line from `includes/config.php`.
- **Protect `data/`.** It holds database backups and login records. `data/.htaccess` covers Apache 2.2 and 2.4. On nginx, add this inside the `server` block (adjust the path if ToplistX is not at the site root):

  ```nginx
  location ^~ /data/ {
      deny all;
  }
  ```

  Then check that `https://<your site>/data/index.html` returns 403 or 404.
- **Backup names.** A backup named `backup.txt` is saved as `backup-<random>.txt`; the control panel shows the name. Backup and template file names must end in `tpl`, `css`, `txt`, `sql`, `bak`, `ttf`, `gif`, `jpg`, `jpeg` or `png`.
- **Banners.** With "Review edited accounts" on, a new banner waits as `pending-<random>.<ext>` in the banner folder until the edit is approved or rejected. Account edits saved before the update can still be approved, but only their editable fields are applied.
