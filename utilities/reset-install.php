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

// Drop every ToplistX table and empty includes/config.php, so the installer
// can be run again. ALL DATA IS LOST. Command line only:
//     php utilities/reset-install.php --confirm

if( PHP_SAPI !== 'cli' )
{
    http_response_code(404);
    exit;
}

if( !in_array('--confirm', $argv ?? array(), true) )
{
    fwrite(STDERR, "This deletes every ToplistX table and all settings. Nothing can be recovered afterwards.\n" .
                   "Run it again with --confirm to go ahead:\n" .
                   "    php " . ($argv[0] ?? 'utilities/reset-install.php') . " --confirm\n");
    exit(1);
}

$_SERVER += array('HTTP_HOST' => 'localhost', 'REQUEST_URI' => '/admin/', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'cli', 'REQUEST_METHOD' => 'GET');
chdir(dirname(__DIR__) . '/admin');

define('ToplistX', TRUE);

require_once('../includes/common.php');
require_once("{$GLOBALS['BASE_DIR']}/includes/mysql.class.php");
require_once("{$GLOBALS['BASE_DIR']}/admin/includes/functions.php");

@set_time_limit(0);

$DB = new DB($C['db_hostname'], $C['db_username'], $C['db_password'], $C['db_name']);
$DB->Connect();

IniParse("{$GLOBALS['BASE_DIR']}/includes/tables.php", $tables, TRUE);

foreach( $tables as $table => $create )
{
    $DB->Update('DROP TABLE IF EXISTS #', array($table));
}

$DB->Disconnect();

FileWrite("{$GLOBALS['BASE_DIR']}/includes/config.php", "<?php\n\$C = array();\n?>");

if( function_exists('opcache_invalidate') )
{
    @opcache_invalidate("{$GLOBALS['BASE_DIR']}/includes/config.php", TRUE);
}

echo "Your ToplistX installation has been reset.\n" .
     "Open admin/install.php in your browser to set it up again.\n";
exit(0);
?>
