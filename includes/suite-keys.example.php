<?php
// Who may call ToplistX's suite API (admin/api.php), and what they may do.
//
// Copy to includes/suite-keys.php (not in git), fill in, and make it readable
// by ToplistX but not writeable by it. Without includes/suite-keys.php the API is off.
//
//   secret      64 hex characters, the same as the caller's copy (NetPanel:
//               this app's 'token' in its includes/config.local.php, made by
//               NetPanel's tools/rotate-secrets.php tokens toplistx)
//   actions     the only actions this caller may use
//   ips         optional: the only caller addresses accepted
//   per_minute  optional: calls a minute (default 60)
//   autologin_as  for get_autologin_url: the administrator account the browser
//               is logged in as (must exist, with full administrator rights)
//
// The contract is suite-api/API.md in the NetPanel repo.

return array(
    'netpanel' => array(
        'secret' => '',
        'actions' => array('stats', 'get_autologin_url', 'approve_listings', 'rebuild_pages', 'run_cron'),
        'autologin_as' => 'administrator',
        // 'ips' => array('10.0.0.5'),
    ),
    // LinkX's central signup and shared member login: LinkX's includes/suite-apps.php
    // holds the same secret
    'linkx-signup' => array(
        'secret' => '',
        'actions' => array('signup_form', 'create_account', 'end_member_sessions', 'unlink_member'),
        'per_minute' => 20,
    ),
);
