<?php
// Shared member login (suite Phase 7): the address LinkX sends members to with a
// login token, and where they start when they come here first. The steps are in
// includes/suite-login.php.

require_once('includes/common.php');
require_once("{$GLOBALS['BASE_DIR']}/includes/template.class.php");
require_once("{$GLOBALS['BASE_DIR']}/includes/mysql.class.php");
require_once("{$GLOBALS['BASE_DIR']}/includes/suite-login.php");

SetupRequest();

header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');

$t = new Template();
$t->assign_by_ref('config', $C);
$t->assign('head_items', '');
$t->assign('page_title', 'Member Accounts');
$t->assign('search_term', '');
$t->assign('page', '');
$t->assign('per_page', '');
$t->assign('categories', array());
$t->assign('logged_out', FALSE);
$t->assign('suite_login_url', '');
$t->assign_by_ref('login', $_REQUEST);
if( !isset($_REQUEST['login_username']) || !is_string($_REQUEST['login_username']) ) $_REQUEST['login_username'] = '';

$DB = new DB($C['db_hostname'], $C['db_username'], $C['db_password'], $C['db_name']);
$DB->Connect();

if( SuiteLoginConfig() === null || $C['accounts_status'] == 'closed' )
{
    header('Location: ' . $C['install_url'] . '/accounts.php?r=login', TRUE, 303);
}
else if( ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' )
{
    SuiteLoginLinkSubmit();
}
else if( isset($_GET['token']) )
{
    SuiteLoginFinish();
}
else
{
    SuiteLoginStart();
}

$DB->Disconnect();


function SuiteLoginShowError($message)
{
    global $t;

    $t->assign('errors', array($message));
    $t->assign('suite_login_url', $GLOBALS['C']['install_url'] . '/suite-login.php');
    $t->display('accounts-login.tpl');
}

// Back from LinkX with a token
function SuiteLoginFinish()
{
    global $C, $L, $t;

    $member = SuiteLoginRedeem($_GET['token'], $_GET['state'] ?? '');
    if( is_string($member) )
    {
        SuiteLoginShowError($member);
        return;
    }

    $account = SuiteAccountOfMember($member['member_id']);

    // LinkX and ToplistX must agree on which account is the member's
    if( $account && $member['account'] !== null && $member['account'] !== $account['username'] )
    {
        error_log("ToplistX shared login: LinkX names account {$member['account']} for member {$member['member_id']}, ToplistX {$account['username']}");
        SuiteLoginShowError('Your LinkX account and this account do not match; please contact us');
        return;
    }

    if( !$account )
    {
        if( empty($member['link_ticket']) )
        {
            SuiteLoginShowError('Your LinkX account names an account that no longer exists here; please contact us');
            return;
        }

        // A member who has an account here from before the suite links it once
        SuiteLinkSave($member);
        SuiteLoginShowLink($member['username'], null);
        return;
    }

    SuiteLoginOpen($account);
}

function SuiteLoginShowLink($linkx_username, $errors)
{
    global $t;

    $t->assign('linkx_username', $linkx_username);
    $t->assign('errors', $errors);
    $t->display('accounts-suite-link.tpl');
}

// Start the session, or say why the account cannot log in yet
function SuiteLoginOpen($account)
{
    global $C, $L;

    if( $account['status'] != STATUS_ACTIVE )
    {
        SuiteLoginShowError(!empty($account['suspended']) ? $L['ACCOUNT_SUSPENDED'] : $L['ACCOUNT_PENDING']);
        return;
    }

    StartAccountSession($account);
    header('Location: ' . $C['install_url'] . '/accounts.php?r=overview', TRUE, 303);
}

// The member logs in to the existing account with its own password, once
function SuiteLoginLinkSubmit()
{
    global $DB, $C, $L, $t;

    $link = SuiteLinkLoad();
    if( !$link )
    {
        SuiteLoginShowError('The time to link your account has run out; please start again from your LinkX account');
        return;
    }

    $username = isset($_POST['login_username']) && is_string($_POST['login_username']) ? $_POST['login_username'] : '';
    $password = isset($_POST['login_password']) && is_string($_POST['login_password']) ? $_POST['login_password'] : '';

    if( LoginThrottled('account') )
    {
        SuiteLoginShowLink($link['linkx_username'], array($L['LOGIN_THROTTLED'] ?? 'Too many failed logins; please try again later'));
        return;
    }

    EnsurePasswordColumns();
    $account = $username !== '' ? $DB->Row('SELECT * FROM `tlx_accounts` WHERE `username`=?', array($username)) : null;

    if( !$account || $account['username'] !== $username || !PasswordCheck($password, (string)$account['password'], $rehash) )
    {
        LoginFailed('account');
        SuiteLoginShowLink($link['linkx_username'], array($L['INVALID_LOGIN']));
        return;
    }

    LoginSucceeded('account');

    if( SuiteMemberOf($account['username']) !== null )
    {
        SuiteLoginShowLink($link['linkx_username'], array($L['SUITE_LINK_ALREADY']));
        return;
    }

    $linked = SuiteLinkAccount($link, $account);
    SuiteLinkForget();

    if( $linked !== TRUE )
    {
        SuiteLoginShowError($linked);
        return;
    }

    // From now on the account logs in through LinkX; sessions from its old password end
    $DB->Update('DELETE FROM `tlx_account_logins` WHERE `username`=?', array($account['username']));
    SuiteLoginOpen($account);
}
?>
