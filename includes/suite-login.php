<?php
// Shared member login (suite Phase 7): members log in once on LinkX, the suite's
// identity provider, and open ToplistX from there.
//
//  1. suite-login.php (no token) puts a random state in a cookie and sends the
//     browser to LinkX's account.php?r=suite.
//  2. LinkX, once the member is logged in there, sends the browser back to
//     suite-login.php with a single-use, 60-second token and the same state.
//  3. ToplistX checks the state against its cookie, redeems the token with LinkX's
//     API (redeem_login, with ToplistX's own key), and starts the member session
//     for the account linked to the member (tlx_suite_members).
//  4. A member without a linked account here logs in once with the account's
//     own username and password; ToplistX then links it (link_account).
//
// A linked account logs in only through LinkX: its own password, password reset
// and password change are refused, and LinkX ends its sessions (end_member_sessions)
// when the member's password changes there. LinkX's unlink_member undoes the link.
//
// LinkX's address and ToplistX's key are in includes/suite-login-config.php (not
// in git; template includes/suite-login-config.example.php). Without it, every
// account logs in with its own password as before.
// The contract is suite-api/API.md, "Shared member login", in the NetPanel repo.

require_once("{$GLOBALS['BASE_DIR']}/admin/includes/SuiteApi.php");

define('SUITE_LOGIN_APP', 'toplistx');
define('SUITE_STATE_COOKIE', 'toplistx_suite_state');
define('SUITE_LINK_COOKIE', 'toplistx_suite_link');
define('SUITE_STATE_TTL', 600);

/** LinkX's address and this app's key, or null when shared login is off. */
function SuiteLoginConfig()
{
    static $config = FALSE;

    if( $config === FALSE )
    {
        $file = "{$GLOBALS['BASE_DIR']}/includes/suite-login-config.php";
        $loaded = is_file($file) ? require $file : null;
        $config = null;

        if( is_array($loaded) &&
            preg_match('~^https://[^/?#]+(/[^?#]*)?$~i', (string)($loaded['linkx_url'] ?? '')) &&
            preg_match('~^https://[^?#]+$~i', (string)($loaded['api_url'] ?? '')) &&
            is_string($loaded['key_id'] ?? null) && $loaded['key_id'] !== '' &&
            is_string($loaded['secret'] ?? null) && preg_match('~^[0-9a-f]{64}$~', $loaded['secret']) )
        {
            $loaded['linkx_url'] = rtrim($loaded['linkx_url'], '/');
            $config = $loaded;
        }
    }

    return $config;
}

/** The suite member ID an account is linked to, or null. */
function SuiteMemberOf($username)
{
    global $DB;

    EnsureSuiteMembersTable();
    $row = $DB->Row('SELECT `member_id` FROM `tlx_suite_members` WHERE `username`=?', array((string)$username));
    return $row ? $row['member_id'] : null;
}

/** Whether the account must log in through LinkX. */
function SuiteLoginRequired($username)
{
    return SuiteLoginConfig() !== null && SuiteMemberOf($username) !== null;
}

/** The address of LinkX's login, for messages and the login page. */
function SuiteLoginLinkxUrl()
{
    $config = SuiteLoginConfig();
    return $config ? $config['linkx_url'] . '/account.php?r=login' : '';
}

function SuiteLoginCookie($name, $value, $expires)
{
    // SameSite=Lax: the cookie must come back on the top-level redirect from LinkX
    SetSecureCookie($name, $value, $expires, '/', '');
}

/** Step 1: send the browser to LinkX with a new state. */
function SuiteLoginStart()
{
    $config = SuiteLoginConfig();
    $state = RandomToken(32);

    SuiteLoginCookie(SUITE_STATE_COOKIE, $state, time() + SUITE_STATE_TTL);
    header('Cache-Control: no-store');
    header('Location: ' . $config['linkx_url'] . '/account.php?r=suite&app=' . SUITE_LOGIN_APP . '&state=' . $state, TRUE, 303);
}

/**
 * Step 3: check the state, redeem the token. Returns LinkX's answer (member_id,
 * username, email, account, link_ticket) or an error message string.
 */
function SuiteLoginRedeem($token, $state)
{
    $cookie = $_COOKIE[SUITE_STATE_COOKIE] ?? '';
    SuiteLoginCookie(SUITE_STATE_COOKIE, '', time() - 3600);

    if( !is_string($token) || !preg_match('~^[0-9a-f]{64}$~', $token) ||
        !is_string($state) || !preg_match('~^[0-9a-f]{64}$~', $state) ||
        !is_string($cookie) || !hash_equals($cookie, $state) )
    {
        return 'This login link is not valid in this browser; please try again';
    }

    $config = SuiteLoginConfig();
    $answer = SuiteApi::call($config['api_url'], $config['key_id'], $config['secret'], 'redeem_login',
                             array('token' => $token, 'state' => $state), 'POST', 10);

    if( ($answer['status'] ?? '') != 'ok' || !is_array($answer['data'] ?? null) ||
        !preg_match('~^[0-9a-f]{32}$~', (string)($answer['data']['member_id'] ?? '')) )
    {
        error_log('ToplistX shared login: redeem_login: ' . ($answer['message'] ?? 'no answer'));
        return 'The login could not be completed; please try again';
    }

    return $answer['data'];
}

/** The account linked to a member here, if any. */
function SuiteAccountOfMember($member_id)
{
    global $DB;

    EnsureSuiteMembersTable();
    $row = $DB->Row('SELECT `tlx_accounts`.* FROM `tlx_suite_members` JOIN `tlx_accounts` USING (`username`) WHERE `tlx_suite_members`.`member_id`=?', array($member_id));
    return $row ?: null;
}


// ─── Linking an account made before the suite ───────────────────────────────

function SuiteLinkFile($cookie)
{
    $dir = "{$GLOBALS['BASE_DIR']}/data/suite_link";
    if( !is_dir($dir) )
    {
        @mkdir($dir, 0700);
    }

    return "$dir/" . hash('sha256', $cookie);
}

/** Keep LinkX's link ticket on the server, for this browser only. */
function SuiteLinkSave(array $member)
{
    $cookie = RandomToken(32);
    $data = array('ticket' => (string)$member['link_ticket'],
                  'member_id' => $member['member_id'],
                  'linkx_username' => (string)$member['username'],
                  'expires' => time() + min(SUITE_STATE_TTL, intval($member['link_expires_in'] ?? SUITE_STATE_TTL)));

    // Old ones go: a ticket is never needed after it expires
    foreach( glob("{$GLOBALS['BASE_DIR']}/data/suite_link/*") ?: array() as $file )
    {
        if( filemtime($file) < time() - SUITE_STATE_TTL )
        {
            @unlink($file);
        }
    }

    file_put_contents(SuiteLinkFile($cookie), json_encode($data), LOCK_EX);
    SuiteLoginCookie(SUITE_LINK_COOKIE, $cookie, $data['expires']);
}

/** The waiting link for this browser, or null. */
function SuiteLinkLoad()
{
    $cookie = $_COOKIE[SUITE_LINK_COOKIE] ?? '';
    if( !is_string($cookie) || !preg_match('~^[0-9a-f]{64}$~', $cookie) )
    {
        return null;
    }

    $file = SuiteLinkFile($cookie);
    $data = is_file($file) ? json_decode((string)file_get_contents($file), TRUE) : null;
    if( !is_array($data) || intval($data['expires'] ?? 0) < time() )
    {
        @unlink($file);
        return null;
    }

    return $data;
}

function SuiteLinkForget()
{
    $cookie = $_COOKIE[SUITE_LINK_COOKIE] ?? '';
    if( is_string($cookie) && preg_match('~^[0-9a-f]{64}$~', $cookie) )
    {
        @unlink(SuiteLinkFile($cookie));
    }
    SuiteLoginCookie(SUITE_LINK_COOKIE, '', time() - 3600);
}

/**
 * Step 4: the member proved they own an account here; link it on LinkX and here.
 * Returns TRUE or an error message.
 */
function SuiteLinkAccount(array $link, array $account)
{
    global $DB;

    $config = SuiteLoginConfig();
    $answer = SuiteApi::call($config['api_url'], $config['key_id'], $config['secret'], 'link_account',
                             array('link_ticket' => $link['ticket'], 'account' => $account['username']), 'POST', 10);

    if( ($answer['status'] ?? '') != 'ok' || ($answer['data']['member_id'] ?? '') !== $link['member_id'] )
    {
        error_log('ToplistX shared login: link_account: ' . ($answer['message'] ?? 'no answer'));
        return ($answer['message'] ?? '') === 'This account belongs to another member' ?
               'This account is already linked to another member' :
               'The account could not be linked; please start again from your LinkX account';
    }

    EnsureSuiteMembersTable();
    $DB->Update('REPLACE INTO `tlx_suite_members` VALUES (?,?,?)', array($account['username'], $link['member_id'], MYSQL_NOW));

    return TRUE;
}


// ─── Called by LinkX (admin/api.php) ─────────────────────────────────────────

function SuiteMemberParam(array $params)
{
    $member_id = $params['member_id'] ?? '';
    return is_string($member_id) && preg_match('~^[0-9a-f]{32}$~', $member_id) ? $member_id : null;
}

/** end_member_sessions: the member's password changed on LinkX, or the account was suspended. */
function SuiteEndMemberSessions(array $params)
{
    global $DB;

    $member_id = SuiteMemberParam($params);
    if( $member_id === null )
    {
        return array('error' => 400, 'message' => 'member_id must be 32 lower-case hex characters');
    }

    EnsureSuiteMembersTable();
    $ended = 0;
    foreach( $DB->FetchAll('SELECT `username` FROM `tlx_suite_members` WHERE `member_id`=?', array($member_id)) as $row )
    {
        $ended += $DB->Update('DELETE FROM `tlx_account_logins` WHERE `username`=?', array($row['username']));
    }

    return array('sessions_ended' => $ended);
}

/** unlink_member: the LinkX account was deleted; the account here logs in with its own password again. */
function SuiteUnlinkMember(array $params)
{
    global $DB;

    $ended = SuiteEndMemberSessions($params);
    if( isset($ended['error']) )
    {
        return $ended;
    }

    $unlinked = $DB->Update('DELETE FROM `tlx_suite_members` WHERE `member_id`=?', array(SuiteMemberParam($params)));

    return array('sessions_ended' => $ended['sessions_ended'], 'unlinked' => $unlinked);
}
?>
