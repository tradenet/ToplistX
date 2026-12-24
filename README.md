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

## The look of the public pages

The public pages look like the main site (LinkX): its colours, logo and tabs, with breadcrumbs and category buttons.

| File | What it is |
|------|------------|
| `templates/style.css` | Colours and layout of every public page |
| `templates/global-tabs.tpl` | Logo and tabs, shared by all pages |
| `templates/global-header.tpl`, `global-footer.tpl` | Top and bottom of the sign-up, login and search pages; the header includes the tabs file |
| `templates/default-ranking.tpl` | Starting template for ranking pages. Each ranking page keeps its own copy in the database |
| `images/homoonline-logo.png` | The logo, a copy of LinkX's |

**After a change:**

- **Tabs:** save `global-tabs.tpl` in Templates › Script Pages, which recompiles the script pages. Then use Ranking Pages › Recompile Page Templates, and Ranking Pages › Rebuild Pages.
- **A ranking page's layout:** Ranking Pages › Edit Templates, then Rebuild Pages. Changing `default-ranking.tpl` does not change pages that exist.
- **Colours:** after editing `style.css`, raise the number in `style.css?v=2` in the templates, or visitors keep the old file from their browser's cache.

**Good to know:**

- The tabs to the other sections (`/new`, `/tgp/`, `/blog/` and so on) start at the top of the domain. They work when ToplistX is in a folder of the main site, such as `homoonline.com/toplist/`, and not when it has a host name of its own, as on the test server.
- `search.php` does not load `includes/common.php`. Do not use `{date}`, `tdate` or other things from that file in the `global-*.tpl` templates: the search page stops with an error 500. The footer's year shows a way that works.
- **Ad spots:** General Settings has three boxes for ad HTML (for example a Revive Adserver tag), printed as entered: **Header** under the breadcrumbs and **Footer** above the footer, both on every public page, and **Middle** between ranks 5 and 6 of the ranking pages. An empty box shows nothing. The ranking pages show a change after the next rebuild: hourly, or Ranking Pages › Rebuild Pages. A ranking page with its own template needs the `header_ad`, `middle_ad` and `footer_ad` lines from `default-ranking.tpl`.
- **Rotating ads: let Revive do it.** Put one zone's tag in each box and link several banners of the same size to its Revive zone. Revive picks one on every page view, with weights, dates and statistics per banner, and nothing has to be changed or rebuilt here. A box holds one ad, so ToplistX itself has nothing to rotate.
- The number of sites is shown only when there is at least one.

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

## Upgrading: Security Phase 2

- **Reload open control-panel pages after updating.** Every control-panel action now needs a token from the page. Pages opened before the update, and bookmarked action links, will say the request "did not come from your control panel".
- **Program paths are detected.** Global Settings no longer accepts tool paths (php, mysql, mysqldump and so on) from the form; it uses what it detects. A path in `includes/config.php` that is not a plain absolute path is blanked on the next save. Check the `$C['php_cli']`, `$C['mysql']` and `$C['mysqldump']` lines on the live site.
- **Sendmail and SMTP settings are checked.** With "Sendmail" chosen, the location must be a full path such as `/usr/sbin/sendmail`, without options. With "SMTP Server", it must be a hostname, optionally followed by `:port`.
- **E-mail works again.** It was broken on PHP 8: password resets, confirmations and notifications were never sent. Send yourself a test (for example a password reset) after updating.
- **Visitor URLs must be public.** Sign-up and account edits fetch only `http` and `https` addresses on ports 80 and 443 whose hosts resolve to public addresses. Control-panel fetches are not limited.
- **out.php `u=` links.** A `u=` value must be a valid `http(s)` URL. To follow only links you made, turn on "Only follow out.php u= URLs signed by the Encode URLs tool" in Global Settings, and rebuild your links with Settings > Encode URLs. Changing the secret key invalidates those links.
- **Rating and click cookies** are now JSON. Old cookies are ignored, so a visitor may be able to rate a site once more after the update.
- **Errors.** Visitors see a short reference instead of error details; look the reference up in the web server's error log. Logged-in administrators still see details.
- **phpinfo()** is no longer available from `utilities/server-test.php`; use Settings > phpinfo() Function in the control panel.

## Upgrading: Security Phase 3

- **Utilities run from the command line only.** In a browser they do nothing. From the folder where ToplistX is installed:
  - `php utilities/reset-access.php --confirm` restores the "administrator" login with a new password.
  - `php utilities/reset-install.php --confirm` deletes every table and setting.
  - `php utilities/mysql-change.php --host=localhost --user=NAME --database=NAME` changes the database login; it asks for the password.
  - `php utilities/arp-convert.php /path/to/arp --confirm` (or `arphp-convert.php`) imports AutoRank data, replacing the current accounts, categories and pages.
- **Delete old utility copies from `admin/`.** The control panel refuses to run while an old copy of one of these scripts is in `admin/`. The `utilities/` folder itself may stay.
- **`admin/patch.php`** needs you to be logged in to the control panel first, and runs only from its Update database button (or run it with `php admin/patch.php`).
- **`server-test.php`** is for checking a server before installing. It refuses to run once ToplistX is installed; delete it after use.
- **Referrer cookies are signed.** Clicks are credited to the account that sent the visitor only if `in.php` set the cookie after this update. Cookies set before it are ignored, so referral clicks may read low for up to a day. Changing the secret key has the same effect.
- **Password reset** no longer says whether an address has an account. If you customised `templates/accounts-password-reset-confirm.tpl`, change "Your account has been located" to match.
- **Captcha codes** can be tried once; after a wrong answer the visitor gets a new image.
- **Fresh installs** work before Global Settings is saved, and `image.php`, the built-in backup and restore, and `patch.php` work on PHP 8 again.
