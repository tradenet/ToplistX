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

// Autologin from NetPanel (suite-api/API.md in the NetPanel repo): NetPanel asks
// admin/api.php for get_autologin_url, then sends the browser here with a
// single-use, 60-second token. A valid token starts a normal control panel
// session for the administrator named in includes/suite-keys.php; anything
// else gets the login page.

declare(strict_types=1);

define('ToplistX', TRUE);
chdir(__DIR__);

require_once('includes/SuiteApi.php');
require_once('../includes/common.php');
require_once("{$GLOBALS['BASE_DIR']}/includes/mysql.class.php");
require_once('includes/functions.php');

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
$account = SuiteApi::useLoginToken(dirname(__DIR__) . '/data/suite-api', $token, $_SERVER['REMOTE_ADDR'] ?? '');

if( $account !== null )
{
    $DB = new DB($C['db_hostname'], $C['db_username'], $C['db_password'], $C['db_name']);
    $DB->Connect();

    // Only an existing full administrator; MySQL compares usernames loosely, so match exactly
    $administrator = $DB->Row('SELECT * FROM `tlx_administrators` WHERE `username`=?', array($account));
    if( $administrator && $administrator['username'] === $account && $administrator['type'] === ACCOUNT_ADMINISTRATOR )
    {
        StartAdminSession($administrator);
    }
}

header('Location: index.php');
exit;
