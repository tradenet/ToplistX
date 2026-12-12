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

// Restore the "administrator" control panel account with a new random password
// and clear the failed-login counters. Command line only:
//     php utilities/reset-access.php --confirm

if( PHP_SAPI !== 'cli' )
{
    http_response_code(404);
    exit;
}

if( !in_array('--confirm', $argv ?? array(), true) )
{
    fwrite(STDERR, "This replaces the ToplistX \"administrator\" control panel account with a new password.\n" .
                   "Run it again with --confirm to go ahead:\n" .
                   "    php " . ($argv[0] ?? 'utilities/reset-access.php') . " --confirm\n");
    exit(1);
}

$_SERVER += array('HTTP_HOST' => 'localhost', 'REQUEST_URI' => '/admin/', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'cli', 'REQUEST_METHOD' => 'GET');
chdir(dirname(__DIR__) . '/admin');

define('ToplistX', TRUE);

require_once('../includes/common.php');
require_once("{$GLOBALS['BASE_DIR']}/includes/mysql.class.php");
require_once("{$GLOBALS['BASE_DIR']}/admin/includes/functions.php");

$DB = new DB($C['db_hostname'], $C['db_username'], $C['db_password'], $C['db_name']);
$DB->Connect();

$password = RandomPassword();
$domain = preg_replace('~^www\.~', '', parse_url($C['install_url'] ?? '', PHP_URL_HOST) ?: 'localhost');

EnsurePasswordColumns();
$DB->Update('DELETE FROM `tlx_administrators` WHERE `username`=?', array('administrator'));
$DB->Update('INSERT INTO `tlx_administrators` VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)',
            array('administrator',
                  PasswordHash($password),
                  null,
                  0,
                  'Administrator',
                  "webmaster@$domain",
                  'administrator',
                  null,
                  null,
                  null,
                  null,
                  0,
                  0));
$DB->Disconnect();

foreach( glob("{$GLOBALS['BASE_DIR']}/data/login_failures/*") ?: array() as $file )
{
    @unlink($file);
}

echo "The ToplistX control panel administrator account has been restored.\n\n" .
     "Username: administrator\n" .
     "Password: $password\n";
exit(0);
?>
