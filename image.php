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

// Initialization
if( !defined('E_STRICT') ) define('E_STRICT', 2048);
error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT);
@set_time_limit(0);
if( function_exists('date_default_timezone_set') )
{
    date_default_timezone_set('America/Chicago');
}

// Load configuration settings
require_once('includes/config.php');
ini_set('display_errors', '0');

$images_url = rtrim($C['ranking_images_url'] ?? '', '/');

// Global Settings never saved: use the images folder next to this script
if( $images_url === '' )
{
    $images_url = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/') . '/images';
}
$extension = $C['ranking_images_extension'] ?? 'png';
$image = 'default';

if( !empty($_GET['id']) && is_string($_GET['id']) )
{
    // Any database problem just shows the default image
    mysqli_report(MYSQLI_REPORT_OFF);
    $db = @mysqli_connect($C['db_hostname'], $C['db_username'], $C['db_password'], $C['db_name']);

    if( $db )
    {
        mysqli_set_charset($db, 'utf8mb4');
        $statement = mysqli_prepare($db, 'SELECT `rank` FROM `tlx_account_ranks` WHERE `username`=?');

        if( $statement )
        {
            $username = $_GET['id'];
            mysqli_stmt_bind_param($statement, 's', $username);
            mysqli_stmt_execute($statement);
            mysqli_stmt_bind_result($statement, $rank);

            if( mysqli_stmt_fetch($statement) && (int)$rank > 0 && (int)$rank <= (int)($C['ranking_images'] ?? 10) )
            {
                $image = (int)$rank;
            }

            mysqli_stmt_close($statement);
        }
        else
        {
            error_log('ToplistX image.php database error: ' . mysqli_error($db));
        }

        mysqli_close($db);
    }
    else
    {
        error_log('ToplistX image.php database error: ' . mysqli_connect_error());
    }
}

header("Location: $images_url/$image.$extension");

?>