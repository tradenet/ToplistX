<?php
// Copyright 2011 JMB Software, Inc.
//
// Licensed under the Apache License, Version 2.0 (the "License");
// you may not use this file except in compliance with the License.
// You may obtain a copy of the License at
//
//    http://www.apache.org/licenses/LICENSE-2.0
//
// Unless required by applicable law or agreed to in writing, software
// distributed under the License is distributed on an "AS IS" BASIS,
// WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
// See the License for the specific language governing permissions and
// limitations under the License.

// The suite API (SUITE-API-1): signed calls from NetPanel and the suite's other
// apps. The contract is suite-api/API.md in the NetPanel repo; the check itself
// is admin/includes/SuiteApi.php, an unchanged copy of NetPanel's.
//
// Who may call which action is set in includes/suite-keys.php (not in git;
// template: includes/suite-keys.example.php). Without that file the API is off.

declare(strict_types=1);

define('ToplistX', TRUE);
chdir(__DIR__);

require_once('includes/SuiteApi.php');

// Answer in JSON whatever happens; details go to the error log only
set_exception_handler(function(Throwable $e): void
{
    error_log('ToplistX suite API: ' . $e);
    SuiteApi::sendError(500, 'Server error');
});

$keys_file = dirname(__DIR__) . '/includes/suite-keys.php';
$keys = is_file($keys_file) ? require $keys_file : null;

if( !is_array($keys) || empty($keys) )
{
    SuiteApi::sendError(503, 'The suite API is not enabled');
}

$state_dir = dirname(__DIR__) . '/data/suite-api';
if( !is_dir($state_dir) && !@mkdir($state_dir, 0770) && !is_dir($state_dir) )
{
    throw new RuntimeException("$state_dir could not be created");
}

$request = SuiteApi::verifyRequest($keys, $state_dir);

// Only now load ToplistX itself: its error handlers print HTML pages, so put JSON ones back
require_once('../includes/common.php');
require_once("{$GLOBALS['BASE_DIR']}/includes/mysql.class.php");
require_once("{$GLOBALS['BASE_DIR']}/includes/template.class.php");
require_once("{$GLOBALS['BASE_DIR']}/admin/includes/functions.php");

set_error_handler(function(int $severity, string $message, string $file, int $line): bool
{
    if( !(error_reporting() & $severity) )
    {
        return false;
    }

    throw new ErrorException($message, 0, $severity, $file, $line);
});
set_exception_handler(function(Throwable $e): void
{
    error_log('ToplistX suite API: ' . $e);
    SuiteApi::sendError(500, 'Server error');
});

$DB = new DB($C['db_hostname'], $C['db_username'], $C['db_password'], $C['db_name']);
$DB->Connect();

switch( $request['action'] )
{
    case 'stats':
        SuiteApi::sendOk(SuiteStats($DB));

    case 'get_autologin_url':
        SuiteApi::sendOk(SuiteAutologinUrl($keys[$request['key']], $request['key'], $state_dir, $C['install_url'] ?? ''));

    case 'approve_listings':
        SuiteApi::sendOk(SuiteApproveAccounts($DB, $C));

    case 'rebuild_pages':
        $started = SuiteApi::startJob($state_dir, $request['key'], 'rebuild_pages', __DIR__, array(array('cron.php', '--rebuild')));
        $started ? SuiteApi::sendOk(array('started' => 'rebuild of the ranking pages'))
                 : SuiteApi::sendError(409, 'The previous rebuild has not finished yet');

    case 'run_cron':
        // The jobs ToplistX's cron documentation schedules every hour; the stats
        // updates do nothing until a new hour or day has started
        $started = SuiteApi::startJob($state_dir, $request['key'], 'run_cron', __DIR__,
                                      array(array('cron.php', '--hourly-stats'), array('cron.php', '--daily-stats'), array('cron.php', '--rebuild')));
        $started ? SuiteApi::sendOk(array('started' => 'hourly and daily stats, then rebuild of the ranking pages'))
                 : SuiteApi::sendError(409, 'The previous run has not finished yet');

    case 'signup_form':
        require_once("{$GLOBALS['BASE_DIR']}/includes/signup.php");
        SuiteApi::sendOk(AccountSignupForm());

    case 'create_account':
        SuiteApi::sendOk(SuiteCreateAccount($request['params']));

    case 'end_member_sessions':
    case 'unlink_member':
        // Shared member login, from LinkX: see includes/suite-login.php
        require_once("{$GLOBALS['BASE_DIR']}/includes/suite-login.php");
        $answer = $request['action'] == 'end_member_sessions' ? SuiteEndMemberSessions($request['params']) : SuiteUnlinkMember($request['params']);
        isset($answer['error']) ? SuiteApi::sendError($answer['error'], $answer['message']) : SuiteApi::sendOk($answer);

    default:
        // Allowed for the key, but not offered by this version of ToplistX
        SuiteApi::sendError(404, 'Unknown action');
}


// A single-use, 60-second link that logs the browser in to the control panel
// as the administrator the key names in 'autologin_as' (see autologin.php)
function SuiteAutologinUrl(array $key, string $key_id, string $state_dir, string $base_url): array
{
    $account = $key['autologin_as'] ?? '';
    if( !is_string($account) || $account === '' )
    {
        SuiteApi::sendError(403, 'Autologin is not set up');
    }

    // The link must be absolute: NetPanel only follows https:// links under the app's address
    if( !preg_match('~^https?://[^/]+~i', $base_url) )
    {
        SuiteApi::sendError(503, "The app's URL is not set in its settings");
    }

    $token = SuiteApi::issueLoginToken($state_dir, $key_id, $account);

    return array('url' => rtrim($base_url, '/') . '/admin/autologin.php?token=' . $token,
                 'expires_in' => SuiteApi::LOGIN_TTL);
}


// Approve every account waiting for review, as the control panel's Approve
// button does. Accounts whose owner has not yet confirmed by e-mail stay
// unconfirmed.
function SuiteApproveAccounts(DB $DB, array $C): array
{
    $t = new Template();
    $t->assign_by_ref('config', $C);

    $approved = 0;
    $email_failed = 0;
    $usernames = array();
    $result = $DB->Query('SELECT `username` FROM `tlx_accounts` WHERE `status`=? ORDER BY `date_added`', array(STATUS_PENDING));
    while( $account = $DB->NextRow($result) )
    {
        $usernames[] = $account['username'];
    }
    $DB->Free($result);

    foreach( $usernames as $username )
    {
        try
        {
            ApproveAccount($username, $t);
        }
        catch( Throwable $e )
        {
            // Only the e-mail runs after the account is made active
            if( !$DB->Count('SELECT COUNT(*) FROM `tlx_accounts` WHERE `username`=? AND `status`=?', array($username, STATUS_ACTIVE)) )
            {
                throw $e;
            }
            error_log('ToplistX suite API: approval e-mail for an account failed: ' . $e->getMessage());
            $email_failed++;
        }
        $approved++;
    }

    return array('approved' => $approved, 'email_failed' => $email_failed);
}


// The numbers on the control panel's front page
function SuiteStats(DB $DB): array
{
    $accounts = array();
    $result = $DB->Query('SELECT `status`, COUNT(*) AS `amount` FROM `tlx_accounts` GROUP BY `status`');
    while( $row = $DB->NextRow($result) )
    {
        $accounts[(string)$row['status']] = (int)$row['amount'];
    }
    $DB->Free($result);

    $stored = array();
    $result = $DB->Query('SELECT `name`, `value` FROM `tlx_stored_values` WHERE `name` IN (?,?)', array('last_rebuild', 'last_backup'));
    while( $row = $DB->NextRow($result) )
    {
        $stored[$row['name']] = $row['value'];
    }
    $DB->Free($result);

    $last_scan = $DB->Row('SELECT MAX(`date_last_run`) AS `last` FROM `tlx_scanner_configs`');

    return array('accounts_total' => array_sum($accounts),
                 'accounts_active' => $DB->Count('SELECT COUNT(*) FROM `tlx_accounts` WHERE `status`=? AND `disabled`=0', array('active')),
                 'accounts_pending' => $accounts['pending'] ?? 0,
                 'accounts_unconfirmed' => $accounts['unconfirmed'] ?? 0,
                 'accounts_disabled' => $DB->Count('SELECT COUNT(*) FROM `tlx_accounts` WHERE `disabled`=1'),
                 'accounts_edited' => $DB->Count('SELECT COUNT(*) FROM `tlx_accounts` WHERE `edited`=1'),
                 'comments_pending' => $DB->Count('SELECT COUNT(*) FROM `tlx_account_comments` WHERE `status`=?', array('pending')),
                 'reports' => $DB->Count('SELECT COUNT(*) FROM `tlx_reports`'),
                 'categories' => $DB->Count('SELECT COUNT(*) FROM `tlx_categories`'),
                 // Stored as a Unix time already moved to ToplistX's time zone setting,
                 // so gmdate() gives the same time as the control panel and the other dates
                 'last_rebuild' => !empty($stored['last_rebuild']) ? gmdate('Y-m-d H:i:s', (int)$stored['last_rebuild']) : null,
                 'last_scan' => $last_scan['last'] ?? null,
                 'last_backup' => !empty($stored['last_backup']) ? $stored['last_backup'] : null);
}


/**
 * create_account (LinkX's central signup): the signup page's own code, without its
 * Turnstile check (LinkX checks the visitor). params: member_id (32 hex, the suite
 * member ID), dry_run (check only), account (the signup fields; the password is
 * sent once and stored only as a hash).
 */
function SuiteCreateAccount(array $params): array
{
    global $C;

    require_once("{$GLOBALS['BASE_DIR']}/includes/signup.php");

    $member_id = $params['member_id'] ?? null;
    if( !is_string($member_id) || !preg_match('~^[0-9a-f]{32}$~', $member_id) )
    {
        SuiteApi::sendError(400, 'member_id must be 32 lower-case hex characters');
    }

    if( !is_array($params['account'] ?? null) )
    {
        SuiteApi::sendError(400, 'account must be an object of signup fields');
    }

    if( $C['accounts_status'] == 'closed' )
    {
        return array('accepted' => FALSE, 'created' => FALSE, 'errors' => array('New accounts are not being accepted at this time'),
                     'account' => '', 'status' => null);
    }

    // Only plain field values; the fields the signup code works out itself are dropped
    $data = array();
    foreach( $params['account'] as $name => $value )
    {
        if( is_string($name) && preg_match('~^[a-z0-9_]{1,64}$~i', $name) && is_scalar($value) &&
            !in_array($name, array('status', 'domain', 'html', 'headers', 'banner_url_local', 'banner_width', 'banner_height', 'category'), TRUE) )
        {
            $data[$name] = (string)$value;
        }
    }
    $data['confirm_password'] = $data['password'] ?? '';

    $dry_run = !empty($params['dry_run']);
    $t = new Template();
    $t->assign_by_ref('config', $C);

    $errors = AccountSignup($data, $t, array('dry_run' => $dry_run, 'suite_member_id' => $member_id));
    $errors = array_values(array_map(fn($e) => html_entity_decode(strip_tags((string)$e), ENT_QUOTES), $errors));

    return array('accepted' => !count($errors),
                 'created' => !$dry_run && !count($errors),
                 'errors' => $errors,
                 'account' => $data['username'] ?? '',
                 'status' => (!$dry_run && !count($errors)) ? $data['status'] : null,
                 'login_url' => rtrim((string)($C['install_url'] ?? ''), '/') . '/accounts.php?r=login');
}
