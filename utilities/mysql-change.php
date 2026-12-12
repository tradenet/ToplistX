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

// Point ToplistX at a different MySQL database. Command line only:
//     php utilities/mysql-change.php --host=localhost --user=NAME --database=NAME
// The password is asked for (or give --password=... to skip the prompt).
// If you are changing the database name, copy the tables to the new database first.

if( PHP_SAPI !== 'cli' )
{
    http_response_code(404);
    exit;
}

$options = getopt('', array('host:', 'user:', 'password:', 'database:'));

if( empty($options['user']) || empty($options['database']) || !is_string($options['user']) || !is_string($options['database']) )
{
    fwrite(STDERR, "Usage: php " . ($argv[0] ?? 'utilities/mysql-change.php') . " [--host=localhost] --user=NAME --database=NAME [--password=PASSWORD]\n");
    exit(1);
}

$settings = array('db_hostname' => is_string($options['host'] ?? null) ? $options['host'] : 'localhost',
                  'db_username' => $options['user'],
                  'db_password' => is_string($options['password'] ?? null) ? $options['password'] : null,
                  'db_name' => $options['database']);

if( $settings['db_password'] === null )
{
    fwrite(STDOUT, "MySQL password for {$settings['db_username']}: ");
    if( DIRECTORY_SEPARATOR == '/' ) @shell_exec('stty -echo 2>/dev/null');
    $settings['db_password'] = rtrim((string)fgets(STDIN), "\r\n");
    if( DIRECTORY_SEPARATOR == '/' ) @shell_exec('stty echo 2>/dev/null');
    fwrite(STDOUT, "\n");
}

$_SERVER += array('HTTP_HOST' => 'localhost', 'REQUEST_URI' => '/admin/', 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'cli', 'REQUEST_METHOD' => 'GET');
chdir(dirname(__DIR__) . '/admin');

define('ToplistX', TRUE);

require_once('../includes/common.php');
require_once("{$GLOBALS['BASE_DIR']}/admin/includes/functions.php");

// Test the new connection before saving it
mysqli_report(MYSQLI_REPORT_OFF);
$handle = @mysqli_connect($settings['db_hostname'], $settings['db_username'], $settings['db_password'], $settings['db_name']);

if( !$handle )
{
    fwrite(STDERR, "Could not connect: " . mysqli_connect_error() . "\nThe settings were not changed.\n");
    exit(1);
}

$result = mysqli_query($handle, 'SELECT VERSION()');
$row = $result ? mysqli_fetch_row($result) : array('');
mysqli_close($handle);

$version = explode('.', (string)$row[0]);

if( (int)$version[0] < 4 )
{
    fwrite(STDERR, "This software requires MySQL version 4.0.0 or newer; the server has version {$row[0]}.\nThe settings were not changed.\n");
    exit(1);
}

WriteConfig($settings);

echo "The MySQL database information has been saved.\n";
exit(0);
?>
