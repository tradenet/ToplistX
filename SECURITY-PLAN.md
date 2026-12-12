# ToplistX Security Hardening Plan

**Prepared:** 2026-12-12
**Codebase:** `/home/gordon/ToplistX`
**Scope:** Security review of the PHP 8 port (MySQL storage) as of commit `bd8e222`
**Phase 1 completed:** 2026-12-12 on branch `security-phase1` (Issues 1–6)
**Phase 2 completed:** 2026-12-12 on branch `security-phase2` (Issues 7–11, plus an Issue 3 follow-up and the e-mail fix from Issue 12)
**Phase 3 completed:** 2026-12-12 on branch `security-phase3` (Issues 12–14)
**Companions:** `TGPX-Phoenix/SECURITY-PLAN.md`, `LinkX/SECURITY-PLAN.md` and `TradeX/SECURITY-PLAN.md`. ToplistX shares the JMB template compiler, `Http` class, error handler and control-panel layout with TGPX, so several fixes there carry over.

---

## Severity Legend

| Level | Meaning |
|---|---|
| **CRITICAL** | An unauthenticated attacker can run code or take over the control panel |
| **HIGH** | An attacker can make an admin act for them, read secrets, or plant files |
| **MEDIUM** | Server-side requests for attackers, open redirects, information leaks |
| **LOW** | Robustness, PHP 8 breakage and repository hygiene |

## What the port already does well

- The `DB` class uses real prepared statements. Values are bound, and the `#` identifier placeholder strips backticks before quoting.
- Admin dispatch only calls functions named `tlx…` (`ValidFunction()`), and the public scripts dispatch through fixed tables.
- Public templates escape user fields with `|htmlspecialchars`, and most admin account views escape with `htmlspecialchars(…, ENT_QUOTES)`.
- `GenericSearch()` (admin/ajax.php) escapes every result row with `ArrayHSC()` before the row template runs, for every table except `tlx_accounts`. Comment, scanner, blacklist, category, field and administrator lists are escaped this way.
- `admin/cron.php` and `admin/scanner.php` refuse to run outside the CLI.
- The admin panel refuses to run while `utilities/` exists, so a working install has deleted it.
- Banner files are always saved with an image extension at sign-up.

---

## Issue Summary

| # | Severity | Phase | Status | Category | Affected Files |
|---|---|---|---|---|---|
| 1 | CRITICAL | 1 | ✅ | Unauthenticated command injection: the sign-up blacklist check passes the site URL's host to `dig` through the shell | `includes/common.php`, `includes/validator.class.php` |
| 2 | CRITICAL | 1 | ✅ | Control-panel login bypass: the session cookie is compared with `==`, so `session=` matches an empty or NULL session (fresh install, or after logout) | `admin/includes/functions.php`, `admin/index.php`, `admin/install.php` |
| 3 | MEDIUM | 1 | ✅ | Unescaped account data in the control panel (labels, dates, quick-scan host); comments were already escaped (corrected, was CRITICAL) | `admin/includes/accounts-search-tr.php`, `admin/includes/accounts-quickscan.php`, `admin/includes/accounts-stats.php`, `rate.php` |
| 4 | HIGH | 1 | ✅ | Account edits under review store the whole request; approving one writes an attacker-named file into the banner directory and would apply any column | `accounts.php`, `admin/ajax.php`, `includes/common.php` |
| 5 | HIGH | 1 | ✅ | Database backups in `data/` protected only by an Apache 2.2 `.htaccess` written at install; open on nginx and Apache 2.4 | `data/`, `admin/install.php`, `admin/index.php` |
| 6 | HIGH | 1 | ✅ | Logins: unsalted SHA-1 for admins and accounts, no rate limit, predictable session and reset IDs, account sessions that never expire, no cookie flags | `admin/includes/functions.php`, `includes/common.php`, `accounts.php`, `code.php` |
| 7 | HIGH | 2 | ✅ | No CSRF protection, every handler accepts GET, and admin requests reach code: config keys, tool paths, language file, restore filename | `admin/index.php`, `admin/ajax.php`, `admin/includes/functions.php` |
| 8 | MEDIUM | 2 | ✅ | `unserialize()` of visitor cookies (the admin case reads the database, see the correction) | `out.php`, `rate.php`, `admin/index.php`, others |
| 9 | MEDIUM | 2 | ✅ | SSRF from the public sign-up and edit forms: any host and port (the `file://` redirect claim was wrong, see the correction) | `includes/http.class.php`, `accounts.php` |
| 10 | MEDIUM | 2 | ✅ | Open redirects through `out.php?u=` and the admin login's `ref_url` | `out.php`, `admin/index.php` |
| 11 | MEDIUM | 2 | ✅ | Errors shown to visitors with SQL text and stack traces; `server-test.php` exposes `phpinfo()` | `includes/common.php`, `includes/mysql.class.php`, `in.php`, `utilities/server-test.php` |
| 12 | LOW | 3 | ✅ | PHP 8 breakage: e-mail (fixed in Phase 2), settings missing until Global Settings is saved, undefined template variables, `image.php` uses `mysql_*`, built-in backup calls removed functions | several |
| 13 | LOW | 3 | ✅ | Deployment hygiene: config and language files rewritten in place and tracked in git, utilities with no login, unauthenticated `patch.php`, installer config-key injection | `includes/config.php`, `includes/language.php`, `utilities/`, `admin/patch.php`, `admin/install.php` |
| 14 | LOW | 3 | ✅ | Smaller items: captcha guessing, e-mail enumeration, missing IP access-list checks, click and rating fraud | several |

---

## Issue 1 — CRITICAL: Command Injection through `dig` at Sign-Up

`CheckBlacklistAccount()` calls `GetNameServers($account['site_url'])`, which runs:

```php
shell_exec("{$C['dig']} $domain NS +nocmd +nostats +noquestion +nocomment");
```

`$domain` is the host from `parse_url()` with no escaping. The only check on the URL is `V_URL`, `^http(s)?://[\w-]+\.[\w-]+(\S+)?$`, which accepts any non-space characters after the first dot. `parse_url()` keeps `$`, `(`, `)` and `{}` in the host.

Tested:
- `http://example.com$(id${IFS}-un).x/` passes `V_URL`.
- `parse_url()` gives the host `example.com$(id${IFS}-un).x`.
- The shell expanded it to `example.comgordon.x`, so the command ran.

When it is reachable:
- `$C['dig']` is set whenever **Global Settings** has been saved on a server with `dig` installed. `tlxGeneralSettingsSave()` merges the detected tool paths into the config, and `dig` ships with most Linux servers.
- `tlxAccountAdd()` (public, `accounts.php?r=accountadd`) runs the blacklist check even when the site URL cannot be fetched. It only needs the first validation to pass (username, password, e-mail and URL format, plus the captcha if it is on).
- Account edits (`r=accountupdate`) reach the same code for any logged-in account.

Check the live site now: if `includes/config.php` has a non-empty `$C['dig']`, anyone can run commands as the web user.

### Fix

- Look name servers up with `dns_get_record($domain, DNS_NS)` and drop the `dig` call and setting. TradeX's `get_dns()` fix did the same.
- Validate the host as a hostname, `^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?(?:\.[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)+$`, before any use. Make `V_URL` check `parse_url()` results instead of the loose regex.
- Wherever a shell is still used, escape every argument with `escapeshellarg()`.

**Done** (commit `a724210`):
- `GetNameServers()` uses `dns_get_record(DNS_NS)` and walks up to the parent domains until it finds records. It returns nothing for an invalid host or an IP address. Nothing calls `dig` any more, and server detection no longer looks for it.
- New `IsValidHostname()` and `IsValidHttpUrl()` in `includes/common.php`. `V_URL` and the working-URL checks also require `IsValidHttpUrl()`: http or https, no whitespace or control characters, and a valid host or IPv4 address.
- The blacklist check looks name servers up only when the blacklist has `dns` entries.
- Tested: 20 unit checks (hosts with `$( )`, backticks, `;`, spaces and quotes refused; real names accepted; name servers found for a subdomain) and 3 database checks of the blacklist path. The shell is never reached; the old code's command substitution was shown with a harmless stand-in for `dig`.

---

## Issue 2 — CRITICAL: Control-Panel Login Bypass

`ValidLogin()` accepts the `toplistx` cookie when:

```php
$cookie['session'] == $administrator['session']
```

Two states store a session that a crafted cookie matches:
- The installer creates `administrator` with an empty session `''`.
- Logging out (`tlxLogOut`) sets the session to `NULL`.

A cookie of `toplistx=username=administrator&session=` matches both, because in PHP 8 `'' == ''` and `'' == null` are true. Tested: both comparisons return `true`. The session is then older than `SESSION_LENGTH`, so the server issues the attacker a fresh, valid session cookie.

Other weaknesses in the same code:
- Admin sessions never end. They are rotated every 10 minutes, and each rotation extends them.
- The cookie has no `HttpOnly`, `Secure` or `SameSite` flag, and no path.
- Sessions are not bound to the browser or IP.

### Fix

- Compare with `hash_equals()` on non-empty strings only. Store a hash of the session, not the session itself.
- Treat an empty or NULL stored session as logged out. Logout and install set a random value, never `''`.
- Add idle and absolute timeouts (as in TradeX Issue 4).
- Set the cookie flags, and send the cookie only for the admin path.

**Done** (commit `255d522`, with Issue 6):
- The cookie holds a random token (`random_bytes`); the database keeps only its SHA-1. It is compared with `hash_equals()`, and an empty or NULL stored session never matches.
- Sessions end after 4 hours idle (`ADMIN_SESSION_IDLE`) or 7 days (`ADMIN_SESSION_MAX`). The 10-minute refresh updates the activity time but no longer extends the 7 days.
- The cookie is `HttpOnly`, `SameSite=Lax`, `Secure` on HTTPS, and limited to the control-panel path. Logout and install store NULL, which never matches.

---

## Issue 3 — CRITICAL: Stored XSS in the Control Panel from the Public

- **Comments:** `rate.php` stores the comment's name and text as typed (only the e-mail format is checked). `admin/includes/comments-search-tr.php` prints `name`, `email`, `comment`, `ip_address` and `username` with plain `echo`. Every comment search shows them to the admin.
- **Account edits under review:** `tlxAccountEdit()` stores `serialize($_REQUEST)`, so every parameter **name** the visitor sends is kept. `accounts-search-tr.php` prints each unknown name through `ucwords(str_replace('_', ' ', $name))` without escaping. A parameter named `<img/src=x/onerror=…>` runs in the admin's browser.

Script running as the admin can do anything the control panel can: edit templates (compiled to PHP), change tool paths (Issue 7), or create administrators. Without CSRF tokens (Issue 7), one page view is enough.

### Fix

- Escape every field in `comments-search-tr.php`, and the edited-field labels in `accounts-search-tr.php`. Then review the other `*-tr.php` and edit dialogs for plain `echo` of account, comment, rating or scanner data.
- Store only the fields the edit form has (see Issue 4), so unknown names never reach the page.
- Limit comment name and text length, and reject control characters.

**Correction (found while fixing):** this issue was overstated, and is MEDIUM, not CRITICAL.
- Comments, scanner results and the other lists built by `GenericSearch()` were already escaped by `ArrayHSC()`, so the comment XSS above does not happen. Referrer statistics also escaped their rows.
- An unknown edited-field name does not reach the page on PHP 8: comparing it with the missing account column raises a warning, and `AjaxError` stops the request first. It did break the admin's account search for that page of results.

**Done** (commit `d275ba1`):
- Account search rows escape the field labels, return percent, dates and the reject e-mail options. Edited-data names that are not account columns are skipped, so the search no longer breaks. Edited values and category names were escaped twice; now once.
- Quick scan escapes the resolved address. Referrers become links only for `http(s)` URLs, with `rel="noreferrer"`.
- The scanner stores blacklist reasons unescaped, because the results list escapes them (they used to show as `&amp;lt;`).
- `rate.php` limits comment names to 100 characters. New `h()` and `hjs()` helpers in `includes/common.php`.
- Tested: 12 HTTP checks (comment, edited data, referrer, scanner and blacklist lists, quick scan).

**Follow-up in Phase 2** (commit `2508473`): Phase 1 missed one real gap. After escaping, the account search turned `&quot;` and `&#039;` back into quotes across its whole HTML. A site or banner URL containing a quote, which sign-up accepted, could add attributes to the admin's account list. The un-escaping is gone, and `IsValidHttpUrl()` also refuses `"`, `<`, `>`, `\` and backticks. The same response was a gzip header in front of a zlib stream, sent whatever the client accepted; it is now real gzip, only when accepted. Tested: a stored URL with a quote stays `&quot;` inside the `href` (t3, now 13 checks).

---

## Issue 4 — HIGH: Account Edits under Review Apply Anything

With **Review edited accounts** on, `tlxAccountEdit()` keeps `$_REQUEST` (minus a few keys) in `edit_data`. Approving it (`tlxAccountEditProcess` in `admin/ajax.php`) does the following:
- **File write.** If `banner_data` is set, it writes it to `banner_dir/basename(path of banner_url_local)`. The account holder controls both fields. `SafeFilename()` only blocks `.php`, `.php3`–`.php5`, `.cgi`, `.pl`, `.exe` and `.js`, so `.phtml`, `.phar`, `.pht`, `.shtml` and `.htaccess` get through, into a web-accessible directory. A free account and one **Approve** click is enough.
- **Any column.** Each remaining key becomes `` `$name`=? `` in an `UPDATE` of `tlx_accounts` or `tlx_account_fields`. The key's backticks are "escaped" with a backslash, which MySQL ignores in identifiers. That allows setting `status`, `return_percent`, `password` or `username`, and SQL injection through the key.
- **Crash.** It calls `mysql_real_escape_string()` and reads the private `$DB->handle`, so approval currently stops with a fatal error. The banner file is written **before** that line.

Without review, the edit form has smaller problems:
- `banner_url_local` comes straight from the request.
- `UserDefinedUpdate()` lets an account change user-defined fields that are not marked editable.

### Fix

- Build `edit_data` from a fixed list of editable fields.
- Keep downloaded banner bytes server-side under a generated name and image extension, never a name from the request. Allowlist `gif`/`jpg`/`png`, decided by `getimagesize()`.
- Apply approvals with a fixed column list and bound values. Drop the `mysql_real_escape_string()` call.
- In `UserDefinedUpdate()` for accounts, only update fields with `on_edit` set. Never take `banner_url_local` from the request.
- Make `SafeFilename()` an allowlist of extensions for each use.

**Done** (commit `0b388cc`):
- Edits under review store only the editable account columns (`AccountEditableColumns()`) and the user-defined fields shown on the edit form.
- A new banner waits as `pending-<random>.<gif|jpg|png>`; the extension comes from `getimagesize()`. Approval moves it to `<username>.<ext>`, a newer edit replaces it, and rejecting deletes it. `banner_url_local` is always set by the server, on sign-up, direct edits and approvals.
- Approval writes a fixed column list with bound values. Edit data saved by older versions is limited the same way; its `banner_data` is used only if it is a real image, and its file names are ignored.
- `UserDefinedUpdate()` takes an on-edit-only flag, used for account edits and approvals.
- `SafeFilename()` allows only `tpl`, `css`, `txt`, `sql`, `bak`, `ttf`, `gif`, `jpg`, `jpeg` and `png`, case-insensitively, and refuses dot files, NUL and backslashes.
- Tested: 22 HTTP checks (review on and off, old-style edit data, reject, sign-up) and 20 `SafeFilename()` checks.

---

## Issue 5 — HIGH: Backups and Data Readable over HTTP

`tlxDatabaseBackup()` writes full SQL dumps to `data/<filename>`. They hold admin password hashes, account e-mail addresses and passwords, and comments. The only protection is `data/.htaccess` with `deny from all`:
- The installer writes it, and it is not in the repository.
- It is Apache 2.2 syntax. Apache 2.4 ignores it without `mod_access_compat`, and nginx ignores it entirely.

Backup names are chosen by the admin and easy to guess, for example `backup.sql`.

### Fix

- Ship `data/.htaccess` for Apache 2.2 and 2.4 (as in TradeX Issue 5), and document an nginx `location` block.
- Give backups a random name suffix. Better, store them outside the web root, or serve them only through an admin download handler.
- On the live server, check that `https://<site>/data/` returns 403 or 404.

**Done** (commit `d9a833b`):
- `data/.htaccess` is in the repository and works on Apache 2.2 and 2.4; the installer writes the same rules. The README has the nginx block.
- Backups are named `<name>-<16 hex>.<ext>` (for example `backup-7f82a7dfad31d800.txt`), and the control panel shows the name used. They are no longer made world-writable.
- `.gitignore` keeps runtime files in `data/` (backups, `login_failures/`) out of git.
- Tested over HTTP: names get the random part, `.php` names are refused, and paths are stripped. Not tested on Apache or nginx; check `https://<site>/data/` on the live server.

---

## Issue 6 — HIGH: Passwords, Sessions and Tokens

- Admin and account passwords are unsalted `sha1()`.
- No rate limit on the admin login (`admin/index.php`) or the account login (`accounts.php?r=dologin`).
- Session IDs are `sha1(uniqid(rand(), true) . password)`, and the captcha session is `sha1(uniqid(rand(), true))`. Account confirmation and password-reset IDs are `md5(uniqid(rand(), true))`. `RandomPassword()` uses `rand()`/`array_rand()`, and the installer uses it for the first admin password.
- Account sessions in `tlx_account_logins` never expire: the cookie lasts a day, but the row stays valid until the next login.
- The account login cookie has no flags. Neither login rotates the session on privilege change.

### Fix

- Use `password_hash()`/`password_verify()`, and upgrade SHA-1 hashes on the next login (as in TradeX and TGPX).
- Rate-limit by IP for both logins (as in TradeX Issue 4).
- Use `random_bytes()` for all IDs, tokens and generated passwords, compare them with `hash_equals()`, and add expiry to account sessions.
- Set `HttpOnly`, `SameSite=Lax`, and `Secure` on HTTPS.

**Done** (commit `255d522`):
- Passwords use `password_hash()`. SHA-1 hashes still work and are replaced at the next login. `EnsurePasswordColumns()` widens the password columns to `VARCHAR(255)` before the first new hash is written; new installs create them that wide.
- Both logins lock an IP out for 15 minutes after 10 failures (files in `data/login_failures/`).
- Session, confirmation, reset and captcha IDs and generated passwords come from `random_bytes()`/`random_int()`. Account sessions store only a hash, are compared with `hash_equals()`, and expire after a day.
- Both cookies are `HttpOnly`, `SameSite=Lax` and `Secure` on HTTPS. The default secret key and the settings page's key generator use secure randomness.
- Also fixed: the password reset crashed on a missing `suspended` column, and an array login name caused a `TypeError`.
- Tested: 36 HTTP checks (login bypass cookies, hash upgrade, lockout, expiry, logout, reset).

---

## Issue 7 — HIGH: No CSRF Protection; Admin Requests Reach Code

`SetupRequest()` merges GET and POST, and no handler checks a token. Any page the admin visits can trigger these:
- **`WriteConfig()`** writes `$C['$setting'] = …;` with the **key** from the request unescaped. A key like `x'];system($_GET[c]);//` becomes PHP in `includes/config.php`. The installer calls it with the raw request too.
- **Tool paths.** `tlxGeneralSettingsSave()` does `array_merge($server, $_REQUEST)`, so the request can set `php_cli`, `dig`, `mysqldump`, `mysql` and `convert`. `in.php`, `out.php`, `cron.php` and backups then run them through `shell_exec()`.
- **Language file.** `tlxLanguageFileSave()` escapes `'` but not `\`, so a value ending in `\'` breaks out of the string in `includes/language.php`. Every key in `$L` is overwritten from the request, even when it is absent.
- **Restore.** `tlxDatabaseRestore()` runs `mysql … <$filename` with the name unescaped. `SafeFilename()` blocks `;` and `|`, but not `$( )`, backticks or `&`.
- **Templates.** Script templates are compiled to PHP. This is admin functionality, but CSRF or XSS reaches it.

### Fix

- Add a CSRF token to every admin form and AJAX call, POST-only for changes (as in TradeX Issue 6 and the TGPX `csrf.js`).
- Write the config with `var_export()` of an allowlisted array, and the language file the same way.
- Never take tool paths from the request: detect them, or accept only absolute paths to known binary names.
- Escape the restore filename, and allow only names from a listing of `data/`.

**Done** (commit `8f257a3`):
- The CSRF token is an HMAC of the admin's session token, in a `<meta>` tag. `admin/includes/csrf.js` wraps `jQuery.ajax` to send it as `X-CSRF-Token` (the bundled jQuery is 1.1.2, whose global AJAX events are unreliable), and adds a hidden `csrf_token` to every posted form.
- `ajax.php` requires the token for every call. `index.php` requires it for every handler except page views (`tlxSh…`) and the three read-only template Load actions. `tlxShPagesRecompile` writes, so it needs the token too. Only logout, optimize and recompile, which are opened by link, accept the token in the URL; the menu links carry it.
- `WriteConfig()` keeps only `[a-z0-9_]` keys with scalar values, writes them with `var_export()` under `flock()`, and blanks a program path that is not a plain absolute path. `IsBool()` matched any value starting with "true" or ending with "false", and wrote the string `'false'` as `TRUE`; both fixed.
- Global Settings takes program paths and server features only from detection, and checks the sendmail path or SMTP host (`mailer`). The mailer quotes the sendmail path for `popen()`.
- The language file is written with `var_export()`, keys missing from the form keep their text, and the save checks the IP access list.
- Restore accepts only an existing file in `data/` and quotes its name (also in `cron.php`, which no longer makes backups world-writable).
- Tested: 32 HTTP checks (no, wrong, old-session and URL tokens refused; pages and token links work; odd keys, quotes, backslashes and `$` round-trip through the config; request tool paths ignored; mailer validation; language file; restore), and 9 browser checks in jsdom with the real jQuery 1.1.2 (AJAX, `ajaxSubmit`, an own `beforeSend`, posted forms, the Encode URLs tool).

---

## Issue 8 — MEDIUM: `unserialize()` of Untrusted Data

- `out.php` unserializes the visitor's `tlxsent` cookie, and `rate.php` the `toplistx_ratings` cookie.
- `admin/index.php` (scanner configuration) unserializes `$_REQUEST['configuration']`, which is reachable by CSRF.

No application class has magic methods today, but this is still object injection from visitors, and PHP's `unserialize()` has a history of memory-safety bugs.

Stored values (`edit_data`, `last_updates`, scanner configs and others) are unserialized without `allowed_classes`.

### Fix

- Use JSON (or a list of usernames) for the two cookies, and sign them if they decide anything.
- Pass the scanner configuration as fields, not a serialized blob.
- Add `['allowed_classes' => false]` to every remaining call.

**Correction:** the scanner configuration in `admin/index.php` is read from the database row (the request is replaced by the row first), not from the request.

**Done** (commit `7cc9b80`):
- `tlxsent` and `toplistx_ratings` hold JSON lists of usernames, read by `CookieUsernames()`: only `[A-Za-z0-9_]` names, at most 4 KB, newest 100 kept. Old serialized cookies read as empty. Both are `HttpOnly` and `SameSite=Lax`. They were not signed: forging them only stops the visitor's own clicks or ratings from counting.
- Every other `unserialize()` passes `allowed_classes => false` and checks for an array.
- Also fixed: `out.php` stopped on an account missing from the list, and `rate.php` read a missing cookie.
- Tested: 11 HTTP checks (JSON cookies set; serialized, object and bad entries ignored; the ratings cookie still blocks a repeat rating).

---

## Issue 9 — MEDIUM: SSRF from Sign-Up and Account Edits

`Http::Get()` is called on the visitor's `site_url` and `banner_url`:
- It connects to any host and port, including loopback, private ranges and cloud metadata.
- `GetCurl()` follows redirects itself through `RelativeToAbsolute()`, so a `Location: file:///…` or `gopher://…` reaches curl, which supports them.
- Fetch errors and blacklist matches are shown back to the visitor.

### Fix

Port TradeX's `HTTP::CheckTarget()`:
- `http`/`https` only, on standard ports.
- Resolve the host and refuse non-public addresses, then pin the resolved IP.
- Re-check every redirect, and set `CURLOPT_PROTOCOLS`/`CURLOPT_REDIR_PROTOCOLS`.

Use it for all public fetches.

**Correction:** a `Location: file://…` header never reached curl. `RelativeToAbsolute()` treats anything not starting with `http(s)://` as a path on the same site.

**Done** (commit `dc0198d`):
- `Http::CheckTarget()` allows http and https on ports 80 and 443 to hosts whose addresses are all public, and pins curl to the checked address with `CURLOPT_RESOLVE`. Each redirect is checked again, and the socket fallback checks the same way.
- Checks are on by default. The control panel's own fetches (quick scan, scanner, admin account add and edit) turn them off, since they act for the administrator. A proxy is not used for checked requests.
- curl only speaks HTTP and HTTPS (`CURLOPT_PROTOCOLS`, `CURLOPT_REDIR_PROTOCOLS`) and never follows redirects itself.
- `$C['allow_private_urls'] = TRUE;` in `config.php` turns the checks off. It is for testing and is not on the settings page.
- Also fixed: `Http::Get()` unset its results, so reading `errstr` after a successful fetch warned (and stopped the page), and `RelativeToAbsolute()` warned for URLs without a port.
- Tested: 27 unit checks (loopback, private, CGNAT, link-local and metadata addresses, integer and short IP forms, other ports and schemes refused; public names pinned), and 10 HTTP checks (sign-up and edit with internal URLs refused, and the local server never contacted).

---

## Issue 10 — MEDIUM: Open Redirects

- `out.php?s=100&u=<any URL>` (or `f=1` on a first click) redirects anywhere.
- After admin login, `header("Location: http://{$_SERVER['HTTP_HOST']}" . ref_url)` with `ref_url=@evil.example/` goes to `evil.example`.

### Fix

- Sign `u` values that ToplistX generates (as in TradeX Issue 11), or allowlist hosts.
- Accept `ref_url` only as a path starting with `/` but not `//`.

**Done** (commit `75385b2`):
- `out.php` follows `u=` only if it is a valid http(s) URL; otherwise it uses the Alternate Out URL.
- A new Global Settings checkbox, **Only follow out.php u= URLs signed by the Encode URLs tool**, is off by default. When on, `u=` also needs `us=`, an HMAC-SHA256 of the URL keyed with the secret key (128 bits). Changing the secret key invalidates signatures already in pages.
- The Encode URLs tool encodes on the server and adds the signature. Its old JavaScript only replaced the first `+`, `/`, `@` and `*` in each URL.
- After login, `ref_url` is followed only as a local path (not `//host`, `/\host` or a full URL), with a relative `Location`.
- Tested: 24 HTTP checks.

---

## Issue 11 — MEDIUM: Error Details Shown to Visitors

- `Error()` shows the message, file and a stack trace on public pages. Query failures include the SQL text (`trigger_error(… "<br />$query")`).
- `in.php` does `die(mysqli_error())` and `die(mysqli_connect_error())`.
- `DB::Count()` and `QueryWithPagination()` call `error_log()` with query text.
- `utilities/server-test.php?a=phpinfo` prints `phpinfo()` to anyone while `utilities/` is on the server.

### Fix

Log details, and show visitors a generic message. Keep details in the control panel only, escaped and with relative paths (as in TradeX Issue 13). Remove the `phpinfo` switch.

**Done** (commit `937f1ca`):
- `Error()` logs message, file, line and trace with an 8-character reference, and shows visitors only that reference, with status 500. A logged-in administrator, the installer and the command line still see details. `ajax.php` does the same for anyone not logged in.
- Uncaught exceptions (mysqli throws them on PHP 8.1+) go through the same path; in `ajax.php` they come back as JSON.
- PHP 8.4 raises a deprecation before every `trigger_error(…, E_USER_ERROR)`, and `Error()` stopped on it, so the real message was never shown. Both handlers skip that one deprecation.
- `in.php` logs MySQL errors and answers an empty 500; its mysqli calls no longer throw.
- `utilities/server-test.php` no longer offers `phpinfo()`.
- Query text still goes to the server log from `DB::Count()`; logs are not public, so that was left.
- Tested: 10 HTTP checks (public error shows only the reference, which is in the log; admin and admin AJAX see details; database failures in `in.php` and `out.php` hide details).

---

## Issue 12 — LOW: PHP 8 Breakage

- **Correction:** the audit said sign-ups and edits always crash because `GetUserAccountFields()` returns `NULL`. That was wrong: the function builds and returns the field list, and the Phase 1 tests submit sign-ups and edits with custom fields.
- **No e-mail is ever sent.** `includes/mailer.class.php` declares `private int $mailer` and the other settings as private, and `SendMail()` sets them from outside, which is a fatal error. Password resets, confirmations and notifications all stop there. **Fixed in Phase 2** (commit `83218ff`): the settings are public, `$type` is a string, values are cast and defaulted, CR/LF is stripped from headers, and SMTP honours `host:port`. Tested with a stand-in sendmail: the reset link and new password are both sent (5 checks).
- **Undefined template variables.** Compiled templates read `$this->vars['name']` directly, so a template that tests a variable the code never assigned stops the page on PHP 8 (found on the password-reset confirmation page, fixed there). Compile variable reads with `?? null`.
- **Settings missing until Global Settings is saved.** `accounts_status`, `use_words`, `shell_exec` and others are not in a fresh `config.php`, so pages that read them stop with "Undefined array key".
- **Templates:** the `htmlspecialchars` modifier on a NULL value (for example an account without a title on the overview page) is deprecated in PHP 8.1+, so the page stops. Cast to string in the template compiler.
- **The error handler exits on every warning**, so any undefined array key stops the request, as in TradeX.
- **`image.php`** uses `mysql_connect()` and the other removed `mysql_*` functions, so it always fails.
- **Edit approval** called `mysql_real_escape_string()` (fixed with Issue 4). **`DoBackup()`** calls `mysql_unbuffered_query()` and the private `$DB->handle`.
- **`admin/patch.php`** uses `TYPE=MyISAM`, which MySQL 5.5+ rejects.
- **`comments.php`** passes `pp`/`p` to typed `int` parameters. `pp=0` divides by zero, and non-numeric values throw a `TypeError`.

### Fix

Make the `Mailer` settings public, or set them through the constructor. Fill missing settings with defaults. Move `image.php` to the `DB` class. Replace the removed calls, and cast and clamp `p`/`pp` (as in TradeX Issue 15).

**Done** (commit `8036e8c`; e-mail in Phase 2):
- **Templates:** the compiler reads variables as `($this->vars['x'] ?? null)` in output and `{if}` tags, and casts the input of string modifiers (`htmlspecialchars`, `urlencode`, `nl2br` and others) to string. Assignment targets are unchanged. All shipped templates compile and pass `php -l`.
- **Settings:** `ConfigDefaults()` in `includes/common.php` holds the 51 settings that do not depend on the server. They fill in whatever `config.php` lacks, and Global Settings uses the same list for its first form, so the two cannot drift apart.
- **`image.php`** uses mysqli prepared statements and logs database errors. Without a Ranking Images URL setting, it uses the `images` folder next to itself.
- **Backup and restore** without the shell tools go through a new `DB::RawQuery()`, so the private handle stays private. Backups now keep NULL and empty strings apart.
- **`patch.php`:** `ENGINE=MyISAM`.
- **`comments.php`:** `p` and `pp` must be digits; `pp` is clamped to 1–100.
- **Found while testing:**
  - Sign-up stopped on PHP 8 whenever the form had no banner size fields (`Undefined array key "banner_width"`); they now default to 0. Text fields sent as arrays count as empty. A site URL without a host no longer stops sign-up or the control panel's account forms.
  - The account overview and the control panel's account search stopped for accounts without stats, because `number_format(null)` is deprecated; inputs are cast.
  - The Issue 11 test used that sign-up failure to produce a public error. It now uses a test-only page.
- **Not changed:** the error handler still stops on every warning (as decided for TradeX); each warning found was fixed instead.

---

## Issue 13 — LOW: Deployment Hygiene

- **Config and language files in git.** `includes/config.php` (with the database password) and `includes/language.php` are tracked and rewritten in place, so `git pull` conflicts on a live site. The installer asks for mode 666 on them and on every template. Generate them in an ignored location instead, as TradeX did with `data/tracker-config.php`.
- **Utilities.** They run only once copied into `admin/`, and then without any login:
  - `arp-convert.php` and `arphp-convert.php` do `call_user_func($_REQUEST['r'])`, which calls any PHP function.
  - `reset-access.php` gives out a new admin password.
  - `reset-install.php` drops every table and empties the config.
  
  Make them CLI-only, with `--confirm` for the destructive ones (as in TradeX Issue 14).
- **`admin/patch.php`** runs schema changes with no login. Require an admin, or CLI.
- **`admin/install.php`** is open until the config has a database user. Before that, anyone can point the site at their own database and use the `WriteConfig()` key injection (Issue 7).

**Done** (commit `b8f1a92`):
- `reset-access.php`, `reset-install.php`, `arp-convert.php` and `arphp-convert.php` run only from the command line and need `--confirm`; in a browser they answer 404. The converters wipe accounts, categories and pages before importing, so they count as destructive. The `call_user_func($_REQUEST['r'])` dispatch is gone.
- `mysql-change.php` is a command-line tool using mysqli (it used the removed `mysql_*` functions). It prompts for the password and saves only after a test connection works.
- `server-test.php` uses mysqli, escapes MySQL errors and refuses to run next to a configured install. Its MySQL check stays open before installing, like `install.php`. It also reads GD's `JPEG Support` key (`JPG Support` was a warning on PHP 8).
- The scripts work from `utilities/` or `admin/`. **Correction:** the control panel refused to run while a `utilities/` folder existed. Git deployments carry that folder, so a site deployed with git could never use the control panel. The check now looks for old, browser-usable copies in `admin/`, which are the real risk.
- `admin/patch.php` needs a logged-in administrator in a browser; the command line still works.
- The utility and conversion documents describe the command-line use.
- **Maintainer decisions, not changed:**
  - `includes/config.php` and `includes/language.php` stay tracked. Untracking them would make `git pull` delete them on live sites (same decision as TradeX). Since Issue 7 they are written with `var_export()`, and the database password belongs only in the live copy.
  - `install.php` stays open until the database is configured. Install promptly, and delete `install.php` afterwards; the control panel warns while it exists.

---

## Issue 14 — LOW: Smaller Items

- **Captcha:** a wrong answer does not delete the code, so one session can be guessed repeatedly. Delete on every attempt.
- **Password reset** tells visitors whether an e-mail address has an account.
- **Access list:** `tlxShLanguageFile`, `tlxLanguageFileSave` and `tlxScriptTemplateLoad` call `VerifyAdministrator()` but not `CheckAccessList()`, so the IP access list does not cover them.
- **Click fraud:** `out.php` credits clicks to the account named in the visitor's `tlxreferrer` cookie, which anyone can set. In embedded mode the secret key is compared with `!=` and travels in the query string. These are inherent to the design, but signing the referrer cookie with the secret key would stop direct forgery.
- **Rating checks:** `rate.php` trusts the `Referer` header. The `ratings_total` increment binds `$_REQUEST['rating']` after `V_BETWEEN`; cast it to `int`.
- **`in.php`'s own `prepare_query()`** escapes identifier backticks with a backslash (wrong for MySQL), and puts `is_numeric()` values in unquoted. Only server-chosen values reach it today. Switch `in.php` to the `DB` class.

**Done** (commit `84d9138`):
- **Captcha:** the code is deleted on every attempt and compared with `hash_equals()`. An unknown session or an array answer counts as a wrong code (before, it was a PHP error).
- **Password reset:** the same page for every well-formed address: "If an active account uses …". Only active, unsuspended accounts get a confirmation. The `accounts-password-reset-confirm.tpl` wording changed to match; a customised copy of that template should be updated by hand.
- **Access list:** added to `tlxShLanguageFile`, `tlxScriptTemplateLoad` and also `tlxEmailTemplateLoad`, which the audit missed. `tlxLanguageFileSave` was done in Phase 2.
- **Referrer cookie:** `in.php` sets `tlxreferrer` to `username.signature` (HMAC with the secret key). `out.php` credits clicks only to a correct signature, so unsigned and forged cookies are ignored. **Correction:** the embedded-mode secret key is checked in `in.php`, not `out.php`; it is now compared with `hash_equals()`, and an array value is refused.
- **Ratings:** only whole numbers are accepted, and the value is bound as `int`. The `Referer` check stays (it is the design), but a rating without a `Referer` is now simply not counted; before, it was a PHP error.
- **`in.php`:** kept its own light query helper rather than loading the `DB` class on every hit. It now quotes every value, binds booleans as 0/1, turns arrays from the query string into NULL, and doubles backticks in identifiers.
- **Still inherent to the design:** click and rating counts can be inflated by real visits from many addresses; the proxy, robot and IP-log checks are the defence.

---

## Suggested Order

1. **Phase 1 (do first):**
   - Issue 1: replace `dig` with `dns_get_record()` and validate hosts. Until then, remove the `$C['dig']` line from the live `includes/config.php`.
   - Issue 2: fix the session comparison and timeouts.
   - Issue 3: escape account data in the control panel.
   - Issue 4: fixed field lists for account edits and approvals.
   - Issue 5: protect `data/` on Apache 2.4 and nginx.
   - Issue 6: password hashing, rate limits, random tokens.
2. **Phase 2:**
   - Issue 7: CSRF tokens, `var_export()` config and language writes, tool paths and restore.
   - Issues 8–11: `unserialize()`, SSRF, open redirects, error output.
3. **Phase 3:**
   - Issues 12–14: PHP 8 breakage (sign-up included), deployment hygiene, smaller items.

Issues 1 and 2 can be exploited by anyone today, without logging in. If the live site cannot be updated soon, these stopgaps matter most:
- Remove `$C['dig']` from `includes/config.php`.
- Log in to the control panel once and do not log out (so the stored session is not empty or NULL). Or, in MySQL, set every `tlx_administrators.session` to a long random string.
- Block `/data/` at the web server.

## Testing

No MySQL server is installed on this machine, so the claims above were checked with PHP runs against the same code paths:
- the admin session comparison;
- `V_URL` and `parse_url()` with the `dig` command, where `$(id -un)` was expanded by the shell;
- the `GetUserAccountFields()` return value and the warning that follows.

The fix phases need a database for end-to-end tests. A MariaDB server can run unprivileged from the scratchpad, for example from the `mariadb-server` package unpacked with `apt-get download` and `dpkg -x`.

### Phase 1 results (2026-12-12)

Run against a fresh install on MariaDB 10.6 and PHP's built-in server:

| Suite | Checks | Result |
|---|---|---|
| Issue 1 unit checks (hosts, URLs, name servers) | 20 | all pass |
| Issue 1 blacklist database checks | 3 | all pass |
| Issues 2 and 6 over HTTP (logins, sessions, lockout, reset) | 36 | all pass |
| Issue 3 over HTTP (control-panel escaping) | 12 | all pass |
| Issue 4 over HTTP (edits, approval, banners, sign-up) | 22 | all pass |
| Issue 4 `SafeFilename()` checks | 20 | all pass |
| Issue 5 backup names | by hand | as expected |

Not tested: Apache and nginx rules for `data/`, and e-mail delivery (broken before Phase 1; see Issue 12).

### Phase 2 results (2026-12-12)

The Phase 1 suites were updated to send the CSRF token the way the browser does, and all still pass.

| Suite | Checks | Result |
|---|---|---|
| Issue 7 over HTTP (CSRF, config, tool paths, language file, restore) | 32 | all pass |
| Issue 7 in jsdom with the real jQuery 1.1.2 and `csrf.js` | 9 | all pass |
| Issue 3 follow-up (quotes in stored URLs) | in t3, now 13 | all pass |
| Issue 8 over HTTP (cookies) | 11 | all pass |
| Issue 9 unit checks (`CheckTarget()`, protocols, redirects) | 27 | all pass |
| Issue 9 over HTTP (sign-up and edit) | 10 | all pass |
| Issue 10 over HTTP (`u=`, signatures, `ref_url`) | 24 | all pass |
| Issue 11 over HTTP (error output) | 10 | all pass |
| E-mail with a stand-in sendmail | 5 | all pass |

Not tested: SMTP delivery, and a real browser (jsdom ran the control panel's own scripts).

### Phase 3 results (2026-12-12)

All Phase 1 and Phase 2 suites were run again on fresh installs and pass. The Issue 11 suite now has 12 checks: it makes its public error with a test-only page, and checks that sign-up no longer fails.

| Suite | Checks | Result |
|---|---|---|
| Issue 12 template compiler (missing variables, NULL in modifiers) | 9 | all pass |
| Issue 12 over HTTP on a fresh install (sign-up form, captcha, overview, `image.php`, `comments.php`, `patch.php`, built-in backup and restore) | 23 | all pass |
| Issue 13 utilities (browser refused, `--confirm`, reset, converters, `mysql-change`, `server-test`, control-panel guard) | 27 | all pass |
| Issue 14 over HTTP (captcha, password reset, access list, referrer cookie, embedded key, `in.php` values, ratings) | 35 | all pass |

The jsdom suite needs Global Settings saved first: on a fresh install the control panel opens the settings page by itself.

Not tested: the AutoRank conversions with real AutoRank data (only up to the directory check), and `server-test.php` under Apache.
