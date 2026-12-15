<?php
// Shared member login (suite Phase 7): LinkX's address and the key ToplistX uses
// to redeem the login tokens LinkX sends it (includes/suite-login.php).
//
// Copy to includes/suite-login-config.php (not in git), fill in, and make it
// readable by ToplistX but not writeable by it. Without it, members log in with
// their ToplistX password only, as before.
//
//   linkx_url  LinkX's address (its base URL, https)
//   api_url    LinkX's suite API: https://<linkx>/admin/api.php
//   key_id     the key's name in LinkX's includes/suite-keys.php
//   secret     64 hex characters, the same as that key's 'secret'
//
// On LinkX, the key may use only redeem_login and link_account, and its 'app'
// is 'toplistx'; LinkX's includes/suite-apps.php names this site's
// suite-login.php as the toplistx 'login_url'. Add end_member_sessions and
// unlink_member to the 'linkx-signup' key in includes/suite-keys.php.
//
// The contract is suite-api/API.md, "Shared member login", in the NetPanel repo.

return array(
    'linkx_url' => 'https://links.example.com',
    'api_url' => 'https://links.example.com/admin/api.php',
    'key_id' => 'toplistx-login',
    'secret' => '',
);
