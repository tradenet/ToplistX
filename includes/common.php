<?PHP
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

// Globals
$GLOBALS['VERSION'] = '1.0.0-SS';
$GLOBALS['RELEASE'] = 'November 21, 2010 09:09';
$GLOBALS['BASE_DIR'] = realpath(dirname(__FILE__) . '/..');
$GLOBALS['ADMIN_DIR'] = "{$GLOBALS['BASE_DIR']}/admin";
$GLOBALS['FILE_PERMISSIONS'] = 0644;   // never writable by everyone
$GLOBALS['DEFAULT_PAGINATION'] = array('total' => 0, 'pages' => 0, 'page' => 1, 'limit' => 0, 'start' => 0, 'end' => 0, 'prev' => 0, 'next' => 0);
$GLOBALS['L'] = array();
$GLOBALS['DEBUG'] = FALSE;


// Setup error reporting
error_reporting(E_ALL & ~E_NOTICE);
@set_time_limit(0);
@ini_set('pcre.backtrack_limit', 1000000); // PHP 5 sets limits when running regex on large strings, so increase the default
set_error_handler('Error');
set_exception_handler('UncaughtException');
// set_magic_quotes_runtime removed in PHP 5.4
date_default_timezone_set('America/Chicago');
register_shutdown_function('Shutdown');


// Load the language file
if( file_exists("{$GLOBALS['BASE_DIR']}/includes/language.php") )
{
    require_once("{$GLOBALS['BASE_DIR']}/includes/language.php");
}


// Load variables, then fill in any missing settings
if( file_exists("{$GLOBALS['BASE_DIR']}/includes/config.php") )
{
    require_once("{$GLOBALS['BASE_DIR']}/includes/config.php");
}
$C = array_merge(ConfigDefaults(), (isset($C) && is_array($C)) ? $C : array());

// Defaults for settings that do not depend on the server.  They fill in anything
// missing from includes/config.php, such as settings added since it was saved.
function ConfigDefaults()
{
    return array('from_email_name' => 'ToplistX',
                 'email_type' => 0, // MT_PHP, defined further down
                 'mailer' => '/usr/sbin/sendmail',
                 'smtp_port' => 587,
                 'smtp_encryption' => 'tls',
                 'smtp_username' => '',
                 'smtp_password' => '',
                 'date_format' => 'm-d-Y',
                 'time_format' => 'h:i:s',
                 'dec_point' => '.',
                 'thousands_sep' => ',',
                 'timezone' => 0,
                 'using_cron' => 0,
                 'cron_rebuilds' => 0,
                 'redirect_code' => 301,
                 'tracking_mode' => 'embedded',
                 'max_rating' => 5,
                 'min_comment_length' => 10,
                 'max_comment_length' => 500,
                 'comment_interval' => 120,
                 'review_comments' => 0,
                 'accounts_status' => 'open',
                 'review_new_accounts' => 0,
                 'review_edited_accounts' => 0,
                 'signed_out_urls' => 0,
                 'confirm_accounts' => 0,
                 'email_new_accounts' => 0,
                 'min_title_length' => 10,
                 'max_title_length' => 100,
                 'min_desc_length' => 10,
                 'max_desc_length' => 500,
                 'allow_keywords' => 1,
                 'max_keywords' => 8,
                 'return_percent' => 1.0,
                 'banner_max_width' => 468,
                 'banner_max_height' => 60,
                 'banner_max_bytes' => 20480,
                 'banner_force_size' => 0,
                 'download_banners' => 0,
                 'host_banners' => 0,
                 'allow_redirect' => 0,
                 'turnstile_site_key' => '',
                 'turnstile_secret_key' => '',
                 'account_add_captcha' => 0,
                 'rate_captcha' => 0,
                 'page_permissions' => '644',
                 'confirm_approve_process' => 1,
                 'confirm_account_delete' => 1,
                 'confirm_account_lock' => 1,
                 'confirm_edit_process' => 1,
                 'rebuild_interval' => 3600,
                 'ranking_images' => 10,
                 'ranking_images_extension' => 'png');
}



// Statuses
define('STATUS_PENDING', 'pending');
define('STATUS_APPROVED', 'approved');
define('STATUS_UNCONFIRMED', 'unconfirmed');
define('STATUS_ACTIVE', 'active');


// Notifications
define('E_ACCOUNT_ADDED',  0x00000001);
define('E_ACCOUNT_EDITED', 0x00000002);


// Field types
define('FT_CHECKBOX', 'Checkbox');
define('FT_TEXTAREA', 'Textarea');
define('FT_TEXT', 'Text');
define('FT_SELECT', 'Select');


// Date formats
define('DF_DATETIME', 'Y-m-d H:i:s');
define('DF_DATE', 'Y-m-d');
define('DF_SHORT', 'm-d-Y h:ia');


// Mail types
define('MT_PHP', 0);
define('MT_SENDMAIL', 1);
define('MT_SMTP', 2);


// Search types
define('ST_CONTAINS', 'contains');
define('ST_MATCHES', 'matches');
define('ST_STARTS', 'starts');
define('ST_BETWEEN', 'between');
define('ST_GREATER', 'greater');
define('ST_GREATER_EQ', 'greatereq');
define('ST_LESS', 'less');
define('ST_LESS_EQ', 'lesseq');
define('ST_EMPTY', 'empty');
define('ST_ANY', 'any');
define('ST_IN', 'in');
define('ST_NOT_IN', 'not_in');
define('ST_NOT_EMPTY', 'not_empty');
define('ST_NULL', 'null');
define('ST_NOT_MATCHES', 'not_matches');
define('ST_NOT_NULL', 'not_null');


// Other
define('MYSQL_EXPIRES', '2000-01-01 00:00:00');
define('MYSQL_NOW', gmdate(DF_DATETIME, TimeWithTz()));
define('MYSQL_CURDATE', gmdate(DF_DATE, TimeWithTz()));
define('TIME_NOW', TimeWithTz());
define('RE_DATETIME', '~^\d\d\d\d-\d\d-\d\d \d\d:\d\d:\d\d$~');
define('JSON_SUCCESS', 'Success');
define('JSON_FAILURE', 'Failure');


// Blacklist types
$GLOBALS['BLIST_TYPES'] = array('submit_ip' => 'Submitter IP',
                                'email' => 'E-mail Address',
                                'url' => 'Domain/URL',
                                'domain_ip' => 'Domain IP',
                                'word' => 'Word',
                                'html' => 'HTML',
                                'headers' => 'HTTP Headers',
                                'dns' => 'DNS Server');

// Image file extensions
$GLOBALS['IMAGE_EXTENSIONS'] = array('',
                                     'gif',
                                     'jpg',
                                     'png');

function ProcessHourlyStats()
{
    global $DB, $C;

    $now = TIME_NOW;
    $datetime = gmdate('Y-m-d-G', $now);

    // Lock tables to prevent multiple updates
    $DB->Update('LOCK TABLES `tlx_stored_values` WRITE, `tlx_account_hourly_stats` WRITE, `tlx_ip_log_in` WRITE, `tlx_ip_log_out` WRITE, `tlx_ip_log_clicks` WRITE');

    $last_updates = @unserialize((string)GetValue('last_updates'), array('allowed_classes' => FALSE));
    if( !is_array($last_updates) ) $last_updates = array();
    $last_updates += array('hourly' => null, 'daily' => null);

    // Determine if it is time for the hourly update
    if( $last_updates['hourly'] === null )
    {
        $last_updates['hourly'] = $datetime;
        StoreValue('last_updates', serialize($last_updates));
    }
    else if( $last_updates['hourly'] != $datetime )
    {
        list($this_year, $this_month, $this_day, $this_hour) = explode('-', $datetime);
        list($last_year, $last_month, $last_day, $last_hour) = explode('-', $last_updates['hourly']);

        $hour_diff = (mktime($this_hour, 0, 0, $this_month, $this_day, $this_year) - mktime($last_hour, 0, 0, $last_month, $last_day, $last_year)) / 3600;

        if( $hour_diff >= 24 )
        {
            $hour_fields = array();
            foreach( range(0,23) as $index )
            {
                array_push($hour_fields, "`raw_in_$index`=0", "`unique_in_$index`=0", "`raw_out_$index`=0", "`unique_out_$index`=0", "`clicks_$index`=0");
            }

            $DB->Update('UPDATE `tlx_account_hourly_stats` SET ' .
                        join(',', $hour_fields) . ',' .
                        '`raw_in_total`=0,' .
                        '`unique_in_total`=0,' .
                        '`raw_out_total`=0,' .
                        '`unique_out_total`=0,' .
                        '`clicks_total`=0');
        }
        else
        {
            $hours = range($this_hour-$hour_diff+1,$this_hour);
            array_walk($hours, function(&$value, $key) {
                if ($value < 0) {
                    $value += 24;
                }
            });

            $hour_fields = [];
            foreach ($hours as $index) {
                array_push($hour_fields, "`raw_in_$index`=0", "`unique_in_$index`=0", "`raw_out_$index`=0", "`unique_out_$index`=0", "`clicks_$index`=0");
            }

            $DB->Update('UPDATE `tlx_account_hourly_stats` SET ' .
                        join(',', $hour_fields) . ',' .
                        '`raw_in_total`=`raw_in_0`+`raw_in_1`+`raw_in_2`+`raw_in_3`+`raw_in_4`+`raw_in_5`+`raw_in_6`+`raw_in_7`+`raw_in_8`+`raw_in_9`+`raw_in_10`+`raw_in_11`+`raw_in_12`+`raw_in_13`+`raw_in_14`+`raw_in_15`+`raw_in_16`+`raw_in_17`+`raw_in_18`+`raw_in_19`+`raw_in_20`+`raw_in_21`+`raw_in_22`+`raw_in_23`,' .
                        '`unique_in_total`=`unique_in_0`+`unique_in_1`+`unique_in_2`+`unique_in_3`+`unique_in_4`+`unique_in_5`+`unique_in_6`+`unique_in_7`+`unique_in_8`+`unique_in_9`+`unique_in_10`+`unique_in_11`+`unique_in_12`+`unique_in_13`+`unique_in_14`+`unique_in_15`+`unique_in_16`+`unique_in_17`+`unique_in_18`+`unique_in_19`+`unique_in_20`+`unique_in_21`+`unique_in_22`+`unique_in_23`,' .
                        '`raw_out_total`=`raw_out_0`+`raw_out_1`+`raw_out_2`+`raw_out_3`+`raw_out_4`+`raw_out_5`+`raw_out_6`+`raw_out_7`+`raw_out_8`+`raw_out_9`+`raw_out_10`+`raw_out_11`+`raw_out_12`+`raw_out_13`+`raw_out_14`+`raw_out_15`+`raw_out_16`+`raw_out_17`+`raw_out_18`+`raw_out_19`+`raw_out_20`+`raw_out_21`+`raw_out_22`+`raw_out_23`,' .
                        '`unique_out_total`=`unique_out_0`+`unique_out_1`+`unique_out_2`+`unique_out_3`+`unique_out_4`+`unique_out_5`+`unique_out_6`+`unique_out_7`+`unique_out_8`+`unique_out_9`+`unique_out_10`+`unique_out_11`+`unique_out_12`+`unique_out_13`+`unique_out_14`+`unique_out_15`+`unique_out_16`+`unique_out_17`+`unique_out_18`+`unique_out_19`+`unique_out_20`+`unique_out_21`+`unique_out_22`+`unique_out_23`,' .
                        '`clicks_total`=`clicks_0`+`clicks_1`+`clicks_2`+`clicks_3`+`clicks_4`+`clicks_5`+`clicks_6`+`clicks_7`+`clicks_8`+`clicks_9`+`clicks_10`+`clicks_11`+`clicks_12`+`clicks_13`+`clicks_14`+`clicks_15`+`clicks_16`+`clicks_17`+`clicks_18`+`clicks_19`+`clicks_20`+`clicks_21`+`clicks_22`+`clicks_23`');
        }

        // Clear old IP data
        $DB->Update('DELETE FROM `tlx_ip_log_in` WHERE `last_visit` <= DATE_ADD(NOW(), INTERVAL -24 HOUR)');
        $DB->Update('DELETE FROM `tlx_ip_log_out` WHERE `last_visit` <= DATE_ADD(NOW(), INTERVAL -24 HOUR)');
        $DB->Update('DELETE FROM `tlx_ip_log_clicks` WHERE `last_visit` <= DATE_ADD(NOW(), INTERVAL -24 HOUR)');

        // Update proxy and robot percentage
        $result = $DB->Query('SELECT `username`,SUM(`proxy`*`raw_in`)/SUM(`raw_in`) AS `proxy_percent`,SUM(`robot`*`raw_in`)/SUM(`raw_in`) AS `robot_percent` FROM `tlx_ip_log_in` GROUP BY `username`');
        while( $row = $DB->NextRow($result) )
        {
            $DB->Update('UPDATE `tlx_account_hourly_stats` SET `proxy_percent`=?,`robot_percent`=? WHERE `username`=?', array($row['proxy_percent'], $row['robot_percent'], $row['username']));
        }
        $DB->Free($result);

        // Update the hourly value
        $last_updates['hourly'] = $datetime;
        StoreValue('last_updates', serialize($last_updates));
    }

    $DB->Update('UNLOCK TABLES');
}

function ProcessDailyStats()
{
    global $C, $DB;

    $now = TIME_NOW;
    $today = gmdate('Y-m-d', $now);

    // Lock tables to prevent multiple updates
    $DB->Update('LOCK TABLES `tlx_stored_values` WRITE, `tlx_daily_stats` WRITE, `tlx_account_daily_stats` WRITE, `tlx_account_hourly_stats` WRITE, `tlx_accounts` WRITE');

    $last_updates = @unserialize((string)GetValue('last_updates'), array('allowed_classes' => FALSE));
    if( !is_array($last_updates) ) $last_updates = array();
    $last_updates += array('hourly' => null, 'daily' => null);

    // The first run only records the day: there is no earlier day to roll up yet
    if( empty($last_updates['daily']) )
    {
        $last_updates['daily'] = $today;
        StoreValue('last_updates', serialize($last_updates));
    }

    // Determine if it is time for the daily update
    if( $last_updates['daily'] != $today )
    {
        // Generate global stats for the day
        $DB->Update('INSERT INTO ' .
                    '`tlx_daily_stats` ' .
                    'SELECT ' .
                    '?, ' .
                    'COALESCE(SUM(`raw_in_total`), 0), ' .
                    'COALESCE(SUM(`unique_in_total`), 0), ' .
                    'COALESCE(SUM(`raw_out_total`), 0), ' .
                    'COALESCE(SUM(`unique_out_total`), 0), ' .
                    'COALESCE(SUM(`clicks_total`), 0) ' .
                    'FROM ' .
                    '`tlx_account_hourly_stats`', array($last_updates['daily']));

        // Generate stats for each account for the day
        $DB->Update('INSERT INTO ' .
                    '`tlx_account_daily_stats` ' .
                    'SELECT ' .
                    '`username`, ' .
                    '?, ' .
                    '`raw_in_total`, ' .
                    '`unique_in_total`, ' .
                    '`raw_out_total`, ' .
                    '`unique_out_total`, ' .
                    '`clicks_total` ' .
                    'FROM ' .
                    '`tlx_account_hourly_stats`', array($last_updates['daily']));

        // Increment inactive count
        $DB->Update('UPDATE `tlx_accounts` JOIN `tlx_account_daily_stats` USING (`username`) SET `inactive`=`inactive`+1 WHERE `date_stats`=? AND `raw_in`=0', array($last_updates['daily']));

        // Remove global stats for days over a year old
        $DB->Update('DELETE FROM `tlx_daily_stats` WHERE `date_stats` < DATE_ADD(?, INTERVAL -365 DAY)', array("$today 00:00:00"));

        // Remove account stats for days over a year old
        $DB->Update('DELETE FROM `tlx_account_daily_stats` WHERE `date_stats` < DATE_ADD(?, INTERVAL -365 DAY)', array("$today 00:00:00"));

        // Update the daily value
        $last_updates['daily'] = $today;
        StoreValue('last_updates', serialize($last_updates));
    }

    $DB->Update('UNLOCK TABLES');
}

function SorterLastHours($field, $hours)
{
    $hour_now = gmdate('G', TIME_NOW);
    $fields = array();

    for( $i = $hour_now-1; $i > $hour_now-1-$hours; $i-- )
    {
         $fields[] = str_replace('%%', ($i % 24 < 0 ?  24 - abs($i % 24) : $i % 24), "`$field`");
    }

    return join('+', $fields);
}

function RebuildPages($callback = null)
{
    global $DB, $C, $L;

    // One at a time please
    $wouldblock = FALSE;
    $fd = fopen("{$GLOBALS['BASE_DIR']}/data/_build_lock", 'w');
    flock($fd, LOCK_EX|LOCK_NB, $wouldblock);
    if( $wouldblock ) return;



    // Cache items
    $GLOBALS['ICON_CACHE'] =& $DB->FetchAll('SELECT * FROM `tlx_icons`', array(), 'icon_id');
    $GLOBALS['CATEGORY_CACHE'] =& $DB->FetchAll('SELECT * FROM `tlx_categories`', array(), 'category_id');

    // Count total thumbs and galleries
    $GLOBALS['_total_accounts'] = $DB->Count("SELECT COUNT(*) FROM `tlx_accounts` WHERE `status`='active' AND `disabled`=0");

    // Update the last rank information and clear the rank tables
    $DB->Update('UPDATE `tlx_accounts` LEFT JOIN `tlx_account_ranks` USING (`username`) SET `last_rank`=`rank`');
    $DB->Update('UPDATE `tlx_accounts` LEFT JOIN `tlx_account_category_ranks` USING (`username`) SET `last_category_rank`=`category_rank`');
    $DB->Update('DELETE FROM `tlx_account_ranks`');
    $DB->Update('DELETE FROM `tlx_account_category_ranks`');

    // Build each page
    $result = $DB->Query('SELECT * FROM `tlx_pages` ORDER BY `build_order`');
    while( $page = $DB->NextRow($result) )
    {
        if( $callback )
        {
            call_user_func($callback, $page);
        }

        BuildPage($page);
    }
    $DB->Free($result);

    StoreValue('last_rebuild', TIME_NOW);

    // The sitemap for search engines (includes/sitemap.php); never stops a rebuild
    require_once("{$GLOBALS['BASE_DIR']}/includes/sitemap.php");
    $error = SitemapWrite();
    if( $error !== null )
    {
        error_log("ToplistX: sitemap: $error");
    }

    flock($fd, LOCK_UN);
    fclose($fd);
    @chmod("{$GLOBALS['BASE_DIR']}/data/_build_lock", 0660);
}

function BuildPage($page)
{
    global $DB, $C, $L;

    $t = new Template();
    $t->assign_by_ref('this_page', $page);
    $t->assign_by_ref('config', $C);
    
    // Handle null category_id for MIXED category pages
    $page_category = isset($page['category_id']) && isset($GLOBALS['CATEGORY_CACHE'][$page['category_id']]) 
                     ? $GLOBALS['CATEGORY_CACHE'][$page['category_id']] 
                     : array(); // Use empty array instead of null to avoid undefined key errors
    $t->assign_by_ref('page_category', $page_category);
    $t->assign('total_accounts', $GLOBALS['_total_accounts']);

    // The Document Root setting first: cron's --rebuild has no $_SERVER['DOCUMENT_ROOT'], and the
    // web server's can differ from the setting (ToplistX in a folder), so a page must not depend on it
    $doc_root = !empty($C['document_root']) ? $C['document_root'] :
                (!empty($_SERVER['DOCUMENT_ROOT']) ? $_SERVER['DOCUMENT_ROOT'] : $GLOBALS['BASE_DIR']);
    
    $file_path = "{$doc_root}/{$page['filename']}";
    
    // Ensure the directory exists
    $dir = dirname($file_path);
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    
    $fd = fopen($file_path, 'w');
    flock($fd, LOCK_EX);

    // Parse the template
    $generated = $t->parse_compiled($page['compiled']);
    fwrite($fd, trim($generated));
    flock($fd, LOCK_UN);
    fclose($fd);
    
    @chmod($file_path, PageMode());

    $t->cleanup();
}

/**
 * The mode for built pages, from the Page Permissions setting (three octal digits). BuildPages used
 * to convert the setting and BuildPage converted it again, so rebuilt pages got 0043; the setting
 * is now read in one place. A page is never writable by everyone, whatever an older setting says.
 */
// mysql and mysqldump read the database login from a temporary option file
// (0600, in PHP's temporary folder), never from their command line, where
// every user on the server could see the password with ps. FALSE when the
// file can't be written; the callers then use the built-in PHP backup/restore.
function MysqlOptionsFile()
{
    global $C;

    foreach( array('db_username', 'db_password', 'db_hostname') as $key )
    {
        if( preg_match('~[\r\n]~', (string)($C[$key] ?? '')) )
        {
            return FALSE;
        }
    }

    $file = tempnam(sys_get_temp_dir(), 'tlx-my');
    if( $file === FALSE )
    {
        return FALSE;
    }
    @chmod($file, 0600);

    $quote = function($value) { return '"' . str_replace(array('\\', '"'), array('\\\\', '\\"'), (string)$value) . '"'; };
    $data = "[client]\nuser=" . $quote($C['db_username']) . "\npassword=" . $quote($C['db_password']) . "\nhost=" . $quote($C['db_hostname']) . "\n";

    if( file_put_contents($file, $data) === FALSE )
    {
        @unlink($file);
        return FALSE;
    }

    return $file;
}

// The shell command for a mysqldump backup or a mysql restore; it removes the
// option file when the program ends. A backup is 0640, and mysqldump's messages
// go to FILE.errors (removed when empty), not into the SQL.
function MysqlShellCommand($restore, $filename, $options_file, $tables = array())
{
    global $C;

    $options = escapeshellarg($options_file);

    if( $restore )
    {
        $command = "{$C['mysql']} --defaults-extra-file=$options -f " . escapeshellarg($C['db_name']) .
                   " <" . escapeshellarg($filename) . " >/dev/null 2>&1";
    }
    else
    {
        $errors = escapeshellarg("$filename.errors");
        $command = "umask 027; {$C['mysqldump']} --defaults-extra-file=$options --opt " . escapeshellarg($C['db_name']) . " " .
                   join(' ', array_keys($tables)) . " >" . escapeshellarg($filename) . " 2>$errors; " .
                   "[ -s $errors ] || rm -f $errors";
    }

    return "$command; rm -f $options";
}

function PageMode()
{
    global $C;

    $setting = (string)($C['page_permissions'] ?? '');
    $mode = preg_match('~^[0-7]{3}$~', $setting) ? octdec($setting) : $GLOBALS['FILE_PERMISSIONS'];

    return $mode & ~0002;
}

function &LoadAccounts($query, $binds, $ranks, &$fillranks, $storeranks = FALSE, $storecatranks = FALSE, $stats = '')
{
    global $DB, $L, $C;

    $accounts = array();

    list($rank, $end) = explode('-', $ranks);
    $result = $DB->Query($query, $binds);
    while( $account = $DB->NextRow($result) )
    {
        $account['rank'] = $rank++;
        PopulateAccountInfo($account, $stats);

        $accounts[] = $account;

        if( $storeranks )
        {
            $DB->Update('REPLACE INTO `tlx_account_ranks` VALUES (?,?)', array($account['username'], $account['rank']));
        }

        if( $storecatranks )
        {
            $DB->Update('REPLACE INTO `tlx_account_category_ranks` VALUES (?,?)', array($account['username'], $account['rank']));
        }
    }
    $DB->Free($result);

    $fillranks = null;
    if( $rank <= $end )
    {
        $fillranks = array('start' => $rank, 'end' => $end);
    }

    return $accounts;
}

function PopulateAccountInfo(&$account, &$stats)
{
    global $DB, $C, $L;

    $fields = $DB->Row('SELECT * FROM `tlx_account_fields` WHERE `username`=?', array($account['username']));
    if( is_array($fields) )
    {
        $account = array_merge($account, $fields);
    }

    if( empty($account['sorter']) )
        $account['sorter'] = 0;

    $account['timestamp_added'] = strtotime($account['date_added']);
    $account['timestamp_activated'] = strtotime($account['date_activated']);
    $account['average_rating'] = sprintf('%0.2f', ($account['ratings'] > 0 ? $account['ratings_total']/$account['ratings'] : 0));
    $account['comments'] = $DB->Count('SELECT COUNT(*) FROM `tlx_account_comments` WHERE `status`=? AND `username`=?', array('approved', $account['username']));
    // An account may have no category (added in the control panel without one)
    $category = $GLOBALS['CATEGORY_CACHE'][$account['category_id'] ?? ''] ?? array();
    $account['category'] = $category['name'] ?? '';
    $account['category_url'] = $category['page_url'] ?? '';

    $account['icons'] = array();
    $icons =& $DB->FetchAll('SELECT * FROM `tlx_account_icons` WHERE `username`=?', array($account['username']));
    foreach( $icons as $icon )
    {
        if( isset($GLOBALS['ICON_CACHE'][$icon['icon_id']]) )   // an icon deleted since
            $account['icons'][] = $GLOBALS['ICON_CACHE'][$icon['icon_id']]['icon_html'];
    }

    if( !empty($stats) )
    {
        foreach( explode(',', $stats) as $stat )
        {
            if( empty($stat) )
            {
                continue;
            }

            if( preg_match('~^(.*?)_(last|this|yesterday)_?(\d+)?_?(.*)?$~', $stat, $matches) )
            {
                list($full, $field, $type, $amount, $period) = $matches;

                if( $type == 'yesterday' )
                {
                    $type = 'last';
                    $amount = 1;
                    $period = 'day';
                }

                if( empty($amount) )
                {
                    $amount = 1;
                }

                if( stristr($period, 'hour') )
                {
                    $account[$stat] = $DB->Count('SELECT ' .
                                                 ($amount == 24 ? "`$field".'_total`' : SorterLastHours($field.'_%%', $amount)) .
                                                 ' AS `stat` FROM `tlx_account_hourly_stats` WHERE `username`=?', array($account['username']));
                }
                else if( stristr($period, 'day') )
                {
                    $account[$stat] = $DB->Count('SELECT ' .
                                                 ($amount >= 365 ? "SUM(`$field`)" : "SUM(IF(`date_stats` >= DATE_ADD('".MYSQL_CURDATE."', INTERVAL -$amount DAY), `$field`, 0))") .
                                                 ' AS `stat` FROM `tlx_account_daily_stats` WHERE `username`=?', array($account['username']));
                }
            }
        }
    }
}

/** The table that links accounts to suite member IDs (created on first use). */
function EnsureSuiteMembersTable()
{
    global $DB;
    static $done = FALSE;

    if( !$done )
    {
        $DB->Update('CREATE TABLE IF NOT EXISTS `tlx_suite_members` (' .
                    '`username` VARCHAR(32) NOT NULL PRIMARY KEY, ' .
                    '`member_id` CHAR(32) NOT NULL, ' .
                    '`date_added` DATETIME NOT NULL, ' .
                    'INDEX(`member_id`))');
        $done = TRUE;
    }
}

function &DeleteAccount($username, $account = null)
{
    global $DB, $C;

    if( $account == null )
    {
        $account = $DB->Row('SELECT * FROM `tlx_accounts` WHERE `username`=?', array($username));
    }

    if( $account )
    {
        // Remove account data
        $DB->Update('DELETE FROM `tlx_accounts` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_account_fields` WHERE `username`=?', array($username));
        EnsureSuiteMembersTable();
        $DB->Update('DELETE FROM `tlx_suite_members` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_account_confirms` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_account_icons` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_account_logins` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_reports` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_account_hourly_stats` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_account_daily_stats` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_account_country_stats` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_account_referrer_stats` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_ip_log_in` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_ip_log_out` WHERE `username`=?', array($username));
        $DB->Update('DELETE FROM `tlx_ip_log_ratings` WHERE `username`=?', array($username));

        // Remove banner, if exists
        // Only a banner stored on this site (an empty setting would match any URL)
        if( !empty($account['banner_url']) && !empty($C['banner_url']) && stristr($account['banner_url'], $C['banner_url']) )
        {
            $filename = basename($account['banner_url']);
            @unlink("{$C['banner_dir']}/$filename");
        }
    }

    return $account;
}

function RssTimezone()
{
    global $C;

    list($hour, $half) = explode('.', $C['timezone'] ?? 0);

    return sprintf('%s%02d%02d', $hour < 0 ? '-' : '+', abs($hour), $half ? 30 : 0);
}

function strtogmtime($string)
{
    global $C;

    $timezone = $C['timezone'] ?? 0;

    if( date('I', $timestamp) )
    {
        $timezone++;
    }

    $time = strtotime($string);

    if( $time != -1 && $time !== FALSE )
    {
        $zone = intval(date('O')) / 100;
        $time += $zone * 60 * 60;
        return $time - (3600 * $timezone);
    }
    else
    {
        return -1;
    }
}

// Random 12-character password of letters and at least two digits
function RandomPassword()
{
    $chars = array_merge(range('a', 'z'), range('A', 'Z'));
    $numbers = range(0, 9);
    $number_locations = array(random_int(0, 5), random_int(6, 11));
    $password = '';

    for( $i = 0; $i < 12; $i++ )
    {
        if( in_array($i, $number_locations) )
        {
            $password .= $numbers[random_int(0, count($numbers) - 1)];
        }
        else
        {
            $password .= $chars[random_int(0, count($chars) - 1)];
        }
    }

    return $password;
}

function LevelUpUrl($url)
{
    $slash = strrpos($url, '/');

    if( $slash <= 7 )
    {
        return $url;
    }

    return substr($url, 0, $slash);
}

function SendMail($to, $template, &$t, $is_file = TRUE)
{
    global $C;

    if( !class_exists('mailer') )
    {
        require_once("{$GLOBALS['BASE_DIR']}/includes/mailer.class.php");
    }

    $m = new Mailer();
    $m->mailer = (int)($C['email_type'] ?? MT_PHP);
    $m->from = (string)($C['from_email'] ?? '');
    $m->from_name = (string)($C['from_email_name'] ?? '');
    $m->to = (string)$to;

    switch($m->mailer)
    {
        case MT_PHP:
            break;

        case MT_SENDMAIL:
            $m->sendmail = (string)($C['mailer'] ?? '');
            break;

        case MT_SMTP:
            $m->host = (string)($C['mailer'] ?? '');
            $m->port = (int)($C['smtp_port'] ?? 587);
            $m->encryption = (string)($C['smtp_encryption'] ?? 'tls');
            $m->username = (string)($C['smtp_username'] ?? '');
            $m->password = SmtpPassword($C['smtp_password'] ?? '');
            break;
    }

    if( $is_file )
    {
        $template = file_get_contents("{$GLOBALS['BASE_DIR']}/templates/$template");
    }

    $message_parts = array();
    $parsed_template = $t->parse($template);
    IniParse($parsed_template, $message_parts, FALSE);

    $m->subject = (string)($message_parts['subject'] ?? '');
    $m->text_body = (string)($message_parts['plain'] ?? '');
    $m->html_body = (string)($message_parts['html'] ?? '');

    return $m->Send();
}

// The SMTP password is stored encrypted in includes/config.php.  The key is kept
// apart from it, in data/.smtp_key (made on first use, readable by ToplistX only).
function SmtpKeyFile()
{
    return "{$GLOBALS['BASE_DIR']}/data/.smtp_key";
}

function SmtpKey($create)
{
    $file = SmtpKeyFile();

    if( !file_exists($file) )
    {
        if( !$create )
        {
            return FALSE;
        }

        $old_umask = umask(0077);
        $written = @file_put_contents($file, bin2hex(random_bytes(32)), LOCK_EX);
        umask($old_umask);

        if( $written === FALSE )
        {
            return FALSE;
        }
        @chmod($file, 0600);
    }

    $key = @file_get_contents($file);
    if( $key === FALSE || !preg_match('~^[0-9a-f]{64}$~', trim($key)) )
    {
        return FALSE;
    }

    return hex2bin(trim($key));
}

// Returns the stored form of a password, or FALSE if the key could not be made
function SmtpEncrypt($plain)
{
    $plain = (string)$plain;
    if( $plain === '' )
    {
        return '';
    }

    if( ($key = SmtpKey(TRUE)) === FALSE )
    {
        return FALSE;
    }

    $iv = random_bytes(12);
    $tag = '';
    $encrypted = openssl_encrypt($plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);

    return $encrypted === FALSE ? FALSE : 'gcm:' . base64_encode($iv . $tag . $encrypted);
}

function SmtpDecrypt($stored)
{
    $stored = (string)$stored;
    if( strpos($stored, 'gcm:') !== 0 || ($key = SmtpKey(FALSE)) === FALSE )
    {
        return '';
    }

    $data = base64_decode(substr($stored, 4), TRUE);
    if( $data === FALSE || strlen($data) < 29 )
    {
        return '';
    }

    $plain = openssl_decrypt(substr($data, 28), 'aes-256-gcm', $key, OPENSSL_RAW_DATA, substr($data, 0, 12), substr($data, 12, 16));

    return $plain === FALSE ? '' : $plain;
}

// The password to log in with: a stored value from before encryption is plain text
function SmtpPassword($stored)
{
    $stored = (string)$stored;

    return strpos($stored, 'gcm:') === 0 ? SmtpDecrypt($stored) : $stored;
}

function IsEmptyString(&$string)
{
    if( $string === null || preg_match("/^\s*$/s", $string) )
    {
        return TRUE;
    }

    return FALSE;
}

function UserDefinedUpdate($table, $defs_table, $key_name, $key_value, &$data, $on_edit_only = FALSE)
{
    global $DB;

    $bind_list = array();
    $binds = array($table);
    $fields =& $DB->FetchAll('SELECT * FROM #', array($defs_table));

    foreach( $fields as $field )
    {
        // Account holders may only change the fields offered on the edit form
        if( $on_edit_only && empty($field['on_edit']) )
        {
            continue;
        }

        // Handle unchecked checkboxes
        if( $field['type'] == FT_CHECKBOX && !isset($data[$field['name']]) )
        {
            $data[$field['name']] = null;
        }

        // See if new data was supplied
        if( array_key_exists($field['name'], $data) )
        {
            $binds[] = $field['name'];
            $binds[] = $data[$field['name']];
            $bind_list[] = '#=?';
        }
    }

    if( count($binds) > 1 )
    {
        $binds[] = $key_name;
        $binds[] = $key_value;
        $DB->Update('UPDATE # SET '.join(',', $bind_list).' WHERE #=?', $binds);
    }
}

function &GetUserAccountFields($account_data = null)
{
    global $DB;

    if( $account_data == null )
    {
        $account_data = $_REQUEST;
    }

    $fields = array();
    $result = $DB->Query('SELECT * FROM `tlx_account_field_defs`');
    while( $field = $DB->NextRow($result) )
    {
        if( isset($account_data[$field['name']]) )
        {
            $field['value'] = $account_data[$field['name']];
        }
        $fields[] = $field;
    }
    $DB->Free($result);

    return $fields;
}

function TimeWithTz($timestamp = null)
{
    global $C;

    $timezone = $C['timezone'] ?? 0;

    if ($timestamp == null) {
        $timestamp = time();
    }

    if (date('I', $timestamp)) {
        $timezone++;
    }

    return $timestamp + 3600 * $timezone;
}

function UnsetArray(&$array)
{
    $array = array();
}

// Escape text for HTML (and for attributes, with either quote)
// Signature for an out.php u= value, keyed with the secret key
function OutUrlSignature($url)
{
    global $C;

    return substr(hash_hmac('sha256', (string)$url, 'toplistx-out|' . ($C['secret_key'] ?? '')), 0, 32);
}

// The tlxreferrer cookie names the account that sent the visitor, and out.php
// credits clicks to it. in.php signs it with the secret key (see
// in_referrer_signature() in in.php, which must match) so a visitor cannot name
// any account they like.
function ReferrerCookieSignature($username)
{
    global $C;

    return substr(hash_hmac('sha256', (string)$username, 'toplistx-referrer|' . ($C['secret_key'] ?? '')), 0, 32);
}

// The account named by a correctly signed tlxreferrer cookie, or null
function ReferrerCookieAccount()
{
    $value = $_COOKIE['tlxreferrer'] ?? null;

    if( !is_string($value) || !preg_match('~^([^.]+)\.([0-9a-f]{32})$~', $value, $matches) )
    {
        return null;
    }

    return hash_equals(ReferrerCookieSignature($matches[1]), $matches[2]) ? $matches[1] : null;
}

// The skim destination from out.php's u= (and us=), or null to use the normal destination.
// u must be an http(s) URL; with "signed out URLs" on, it must also carry a valid us=.
function OutSkimUrl()
{
    global $C;

    $url = $_GET['u'] ?? null;

    if( !is_string($url) || !IsValidHttpUrl($url) )
    {
        return null;
    }

    if( !empty($C['signed_out_urls']) )
    {
        $signature = $_GET['us'] ?? '';

        if( empty($C['secret_key']) || !is_string($signature) || !hash_equals(OutUrlSignature($url), $signature) )
        {
            return null;
        }
    }

    return $url;
}

// A cookie that holds a list of account usernames, as JSON.  Anything else reads as an empty list.
function CookieUsernames($name)
{
    $list = array();

    if( isset($_COOKIE[$name]) && is_string($_COOKIE[$name]) && strlen($_COOKIE[$name]) <= 4096 )
    {
        $decoded = json_decode($_COOKIE[$name], TRUE);

        if( is_array($decoded) )
        {
            foreach( $decoded as $username )
            {
                if( is_string($username) && preg_match('~^[A-Za-z0-9_]{1,32}$~', $username) )
                {
                    $list[$username] = 1;
                }
            }
        }
    }

    return $list;
}

// The cookie value for a list made by CookieUsernames(); the newest 100 names are kept
function CookieUsernamesValue($list)
{
    return json_encode(array_slice(array_keys($list), -100));
}

function h($string)
{
    return htmlspecialchars((string)$string, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Escape text for a single-quoted JavaScript string inside an HTML attribute
function hjs($string)
{
    return h(addslashes((string)$string));
}

function ArrayHSC(&$array)
{
    if( !is_array($array) )
        return;

    foreach($array as $key => $value)
    {
        if( is_array($array[$key]) )
        {
            ArrayHSC($array[$key]);
        }
        else
        {
            $array[$key] = htmlspecialchars((string)$array[$key], ENT_QUOTES);
        }
    }
}

function IniWrite($filename, &$hash, $keys = null)
{
    if( $keys == null )
        $keys = array_keys($hash);

    $data = '';

    foreach( $keys as $key )
    {
        UnixFormat($hash[$key]);

        $data .= "=>[$key]\n" .
                 trim($hash[$key]) . "\n";
    }

    if( $filename != null )
        FileWrite($filename, $data);
    else
        return $data;
}

function IniParse($string, &$hash, $isfile = TRUE)
{
    if( $hash == null )
        $hash = array();

    if( $isfile )
        $string = file_get_contents($string);

    UnixFormat($string);

    foreach(explode("\n", $string) as $line)
    {
        if( preg_match("/^=>\[(.*?)\]$/", $line, $submatch) )
        {
            if( isset($key) )
            {
                $hash[$key] = trim($hash[$key]);
            }

            $key = $submatch[1];
            $hash[$key] = '';
        }
        else
        {
            $hash[$key] .= "$line\n";
        }
    }

    if( isset($key) )
    {
        $hash[$key] = rtrim($hash[$key]);
    }
}

function StringChop($string, $length, $center = false, $append = null)
{
    // Set the default append string
    if ($append === null) {
        $append = ($center === true) ? ' ... ' : '...';
    }

    // Get some measurements
    $len_string = strlen($string);
    $len_append = strlen($append);

    // If the string is longer than the maximum length, we need to chop it
    if ($len_string > $length) {
        // Check if we want to chop it in half
        if ($center === true) {
            // Get the lengths of each segment
            $len_start = $length / 2;
            $len_end = $len_string - $len_start;

            // Get each segment
            $seg_start = substr($string, 0, $len_start);
            $seg_end = substr($string, $len_end);

            // Stick them together
            $string = trim($seg_start) . $append . trim($seg_end);
        } else {
            // Otherwise, just chop the end off
            $string = trim(substr($string, 0, $length - $len_append)) . $append;
        }
    }

    return $string;
}

function FormatCommaSeparated($string)
{
    if( strlen($string) < 1 || strstr($string, ',') === FALSE )
        return $string;

    $items = array();
    $string = trim($string);

    foreach( explode(',', $string) as $item )
    {
        $items[] = trim($item);
    }

    return join(',', $items);
}

function FormField($options, $value)
{
    $html = '';
    $select_options = explode(',', $options['options']);

    $options['tag_attributes'] = str_replace(array('&quot;', '&#039;'), array('"', "'"), $options['tag_attributes']);

    switch($options['type'])
    {
    case FT_CHECKBOX:
        $tag_value = null;

        if( preg_match('/value\s*=\s*["\']?([^\'"]+)\s?/i', $options['tag_attributes'], $matches) )
        {
            $tag_value = $matches[1];
        }
        else
        {
            $tag_value = 1;
            $options['tag_attributes'] .= ' value="1"';
        }

        $html = "<input " .
                "type=\"checkbox\" " .
                "name=\"{$options['name']}\" " .
                "id=\"{$options['name']}\" " .
                ($value == $tag_value ? "checked=\"checked\" " : '') .
                "{$options['tag_attributes']} />\n";
        break;

    case FT_SELECT:
        $html = "<select " .
                "name=\"{$options['name']}\" " .
                "id=\"{$options['name']}\" " .
                "{$options['tag_attributes']}>\n" .
                OptionTags($select_options, $value, TRUE) .
                "</select>\n";
        break;

    case FT_TEXT:
        $html = "<input " .
                "type=\"text\" " .
                "name=\"{$options['name']}\" " .
                "id=\"{$options['name']}\" " .
                "value=\"$value\" " .
                "{$options['tag_attributes']} />\n";
        break;

    case FT_TEXTAREA:
        $html = "<textarea " .
                "name=\"{$options['name']}\" " .
                "id=\"{$options['name']}\" " .
                "{$options['tag_attributes']}>" .
                $value .
                "</textarea>\n";
        break;
    }

    return $html;
}

function OptionTags($options, $selected = null, $use_values = FALSE, $max_length = 9999)
{
    $html = '';

    if( is_array($options) )
    {
        foreach($options as $key => $value)
        {
            if( $use_values )
                $key = $value;

            $html .= "<option value=\"" . htmlspecialchars($key) . "\"" .
                     ($key == $selected ? ' selected="selected"' : '') .
                     ">" . htmlspecialchars(StringChop($value, $max_length)) . "</option>\n";
        }
    }

    return $html;
}

function OptionTagsAdv($options, $selected, $value, $name, $max_length = 9999)
{
    $html = '';

    if( is_array($options) )
    {
        foreach($options as $option)
        {
            $html .= "<option value=\"" . htmlspecialchars($option[$value]) . "\"" .
                     ((is_array($selected) && in_array($option[$value], $selected) || $option[$value] == $selected) ? ' selected="selected"' : '') .
                     ">" . htmlspecialchars(StringChop($option[$name], $max_length)) . "</option>\n";
        }
    }

    return $html;
}

function UnixFormat(&$string)
{
    $string = str_replace(array("\r\n", "\r"), "\n", $string);
}

function WindowsFormat(&$string)
{
    $string = str_replace(array("\r\n", "\r"), "\n", $string);
    $string = str_replace("\n", "\r\n", $string);
}

function ToBool($value)
{
    if( is_numeric($value) )
    {
        if( $value == 0 )
        {
            return FALSE;
        }
        else
        {
            return TRUE;
        }
    }
    else if( preg_match('~^true$~i', $value) )
    {
        return TRUE;
    }
    else if( preg_match('~^false$~i', $value) )
    {
        return FALSE;
    }

    return FALSE;
}

function IsBool($value)
{
    return is_bool($value) || (is_string($value) && preg_match('/^(true|false)$/i', $value));
}

function SafeAddSlashes(&$string)
{
    $string = preg_replace("/(?<!\\\)'/", "\'", $string);
}

function ArrayCombine($keys, $values)
{
    $combined = array();

    for( $i = 0; $i < count($keys); $i++ )
    {
        $combined[$keys[$i]] = $values[$i];
    }

    return $combined;
}

function ArrayAddSlashes(&$array)
{
    foreach($array as $key => $value)
    {
        if( is_array($array[$key]) )
        {
            ArrayAddSlashes($array[$key]);
        }
        else
        {
            $array[$key] = preg_replace("/(?<!\\\)'/", "\'", $value);
        }
    }
}

function ArrayStripSlashes(&$array)
{
    foreach($array as $key => $value)
    {
        if( is_array($array[$key]) )
        {
            ArrayStripSlashes($array[$key]);
        }
        else
        {
            $array[$key] = stripslashes($value);
        }
    }
}

function SafeFilename($filename, $must_exist = TRUE)
{
    global $L;

    // Only these kinds of files are ever read or written by name
    $safe_exts = array('tpl', 'css', 'txt', 'sql', 'bak', 'ttf', 'gif', 'jpg', 'jpeg', 'png');
    $path_info = pathinfo($filename);
    $basename = $path_info['basename'] ?? '';
    $extension = strtolower($path_info['extension'] ?? '');

    if( $must_exist && !file_exists($filename) )
        trigger_error("{$L['NOT_A_FILE']}: $filename", E_USER_ERROR);

    if( is_dir($filename) )
        trigger_error("{$L['NOT_A_FILE']}: $filename", E_USER_ERROR);

    if( strstr($filename, '..') !== FALSE || strpbrk($filename, "|;\0\\") !== FALSE || $basename === '' || $basename[0] == '.' )
        trigger_error("{$L['UNSAFE_FILENAME']}: $filename", E_USER_ERROR);

    if( !in_array($extension, $safe_exts) )
        trigger_error("{$L['UNSAFE_FILE_EXTENSION']}: $filename", E_USER_ERROR);

    return $filename;
}

// Account columns an account holder may change from the edit form
function AccountEditableColumns()
{
    return array('email', 'site_url', 'domain', 'banner_url', 'banner_url_local', 'banner_height', 'banner_width',
                 'title', 'description', 'keywords', 'category_id');
}

function FileReadLine($file)
{
    $line = '';
    $fh = fopen($file, 'r');

    if( $fh )
    {
        $line = trim(fgets($fh));
        fclose($fh);
    }

    return $line;
}

function FileWrite($file, $data)
{
    $file_mode = file_exists($file) ? 'r+' : 'w';

    $fh = fopen($file, $file_mode);
    flock($fh, LOCK_EX);
    fseek($fh, 0);
    fwrite($fh, $data);
    ftruncate($fh, ftell($fh));
    flock($fh, LOCK_UN);
    fclose($fh);

    @chmod($file, $GLOBALS['FILE_PERMISSIONS']);
}

function FileWriteNew($file, $data)
{
    if( !file_exists($file) )
    {
        FileWrite($file, $data);
    }
}

function FileAppend($file, $data)
{
    $fh = fopen($file, 'a');
    flock($fh, LOCK_EX);
    fwrite($fh, $data);
    flock($fh, LOCK_UN);
    fclose($fh);

    @chmod($file, $GLOBALS['FILE_PERMISSIONS']);
}

function FileRemove($file)
{
    unlink($file);
}

function FileCreate($file)
{
    if( !file_exists($file) )
    {
        FileWrite($file, '');
    }
}

function &DirRead($dir, $pattern)
{
    $contents = array();

    DirTaint($dir);

    $dh = opendir($dir);

    while( false !== ($file = readdir($dh)) )
    {
        $contents[] = $file;
    }

    closedir($dh);

    $contents = preg_grep("/$pattern/i", $contents);

    return $contents;
}

function DirTaint($dir)
{
    if( is_file($dir) )
        trigger_error("Not A Directory: $dir", E_USER_ERROR);

    if( stristr($dir, '..') != FALSE )
        trigger_error("Security Violation: $dir", E_USER_ERROR);
}

function SetupRequest()
{
    // get_magic_quotes_gpc() removed in PHP 5.4, always false in PHP 5.4+
    // No need to strip slashes anymore
    $_REQUEST = array_merge($_POST, $_GET);
}

function Shutdown(): void
{
    global $DB;

    if ($DB instanceof DB) {
        $DB->Disconnect();
    }
}

// May error details be shown to whoever made this request?
function ShowErrorDetails()
{
    return php_sapi_name() == 'cli' ||
           !empty($_SERVER['REMOTE_USER']) && defined('ToplistX') ||
           basename($_SERVER['SCRIPT_NAME'] ?? '') == 'install.php';
}

// Uncaught exceptions (mysqli throws them) are reported like errors
function UncaughtException($e)
{
    Error(E_USER_ERROR, get_class($e) . ': ' . $e->getMessage(), $e->getFile(), $e->getLine());
}

function Error($code, $string, $file, $line)
{
    global $C;

    $reporting = error_reporting();

    if( $reporting == 0 || !($code & $reporting) )
    {
        return;
    }

    // PHP 8.4 warns before every trigger_error(..., E_USER_ERROR); the error itself follows
    if( $code == E_DEPRECATED && strpos($string, 'Passing E_USER_ERROR to trigger_error()') === 0 )
    {
        return TRUE;
    }

    $sapi = php_sapi_name();

    if( $sapi != 'cli' )
    {
        require_once("{$GLOBALS['BASE_DIR']}/includes/template.class.php");
        $t = new Template();
    }

    $file = basename($file);

    // Generate stack trace
    $trace = '';
    $backtrace = debug_backtrace();
    for( $i = 1; $i < count($backtrace); $i++ )
    {
        $tracefile = $backtrace[$i];

        if( !isset($tracefile['line']) || !$tracefile['line'] )
            continue;

        $trace .= "{$tracefile['function']} in " . basename($tracefile['file']) . " on line {$tracefile['line']}<br />";
    }

    // Details go to the log; only a logged-in administrator, the installer and the
    // command line see them.  Visitors get a reference to look up in the log.
    if( $sapi != 'cli' && !ShowErrorDetails() )
    {
        $reference = substr(bin2hex(random_bytes(4)), 0, 8);
        error_log("ToplistX error [$reference]: $string in $file on line $line; " . str_replace('<br />', '; ', $trace));

        if( !headers_sent() )
        {
            header('HTTP/1.0 500 Internal Server Error');
        }

        $string = "An internal error occurred.  If it keeps happening, please tell the site administrator (reference $reference).";
        $trace = '';
        $file = '';
        $line = '';
    }

    if( $sapi != 'cli' )
    {
        $t->assign('trace', $trace);
        $t->assign('error', $string);
        $t->assign('file', $file);
        $t->assign('line', $line);
        $t->assign_by_ref('config', $C);

        if( defined('ToplistX') )
        {
            $t->assign('levelup', '../');
        }

        $t->display('error-fatal.tpl');
    }
    else
    {
        echo "Error on line $line of file $file\n" .
             "$string\n\n" .
             "STACK TRACE:\n" . str_replace('<br />', "\n", $trace) . "\n";
    }

    exit;
}

/**
 * Cloudflare Turnstile through the suite's shared module. A form that asks for the check
 * refuses every submission while either key is missing.
 * $action is the form's data-action: toplistx-signup or toplistx-rate.
 */
function VerifyCaptcha(&$v, string $action)
{
    global $L, $C;

    require_once("{$GLOBALS['BASE_DIR']}/includes/SuiteCaptcha.php");

    $error = SuiteCaptcha::verify($C['turnstile_site_key'], $C['turnstile_secret_key'], $action);

    if( $error !== null )
    {
        $v->SetError(in_array($error, array('not-configured', 'unreachable', 'missing-token'), TRUE) ? SuiteCaptcha::message($error) : $L['INVALID_CODE']);
    }
}

function NullIfEmpty(&$string)
{
    if( IsEmptyString($string) )
    {
        $string = null;
    }
}

function DatetimeToTime(&$datetime)
{
    if( !empty($datetime) )
    {
        $datetime = strtotime($datetime);
    }
}

function PrepareCategoriesBuild()
{
    global $DB;

    $GLOBALS['_prep_category_build'] = TRUE;

    $DB->Update('DELETE FROM `tlx_categories_build`');

    $result = $DB->Query('SELECT * FROM `tlx_categories` WHERE `hidden`=0');
    while( $category = $DB->NextRow($result) )
    {
        $page = $DB->Row('SELECT * FROM `tlx_pages` WHERE `category_id`=? ORDER BY `build_order` LIMIT 1', array($category['category_id']));
        $accounts = $DB->Count('SELECT COUNT(*) FROM `tlx_accounts` WHERE `status`=? AND `disabled`=0 AND `category_id`=?', array(STATUS_ACTIVE, $category['category_id']));

        $DB->Update('INSERT INTO `tlx_categories_build` VALUES (?,?,?,?)',
                    array($category['category_id'],
                          $category['name'],
                          $accounts,
                          $page['filename'] ?? ''));
    }
    $DB->Free($result);
}

// Safe request accessor to avoid undefined array key notices on PHP 8.2+
function Request(string $key, $default = null)
{
    if( isset($_REQUEST[$key]) )
        return $_REQUEST[$key];

    return $default;
}

// Start a member session (password login, or the shared login from LinkX); only
// a hash of the token is stored. Returns the account with its user defined fields.
function StartAccountSession($account)
{
    global $DB, $C;

    $session = RandomToken();
    SetSecureCookie('toplistxaccount', 'username=' . urlencode($account['username']) . '&session=' . $session, time() + ACCOUNT_SESSION_LENGTH, '/', $C['cookie_domain']);
    $DB->Update('DELETE FROM `tlx_account_logins` WHERE `username`=?', array($account['username']));
    $DB->Update('INSERT INTO `tlx_account_logins` VALUES (?,?,?)',
                array($account['username'],
                      sha1($session),
                      time()));

    // Get user defined fields and merge with default partner data
    $user_fields = $DB->Row('SELECT * FROM `tlx_account_fields` WHERE `username`=?', array($account['username']));
    return array_merge($account, (array)$user_fields);
}

function ValidAccountLogin()
{
    global $DB, $C, $L;

    $error = $L['INVALID_LOGIN'];

    // A login takes its fields from a POST only, never from a link (where the password
    // would end up in logs), and only with the login form's token (no login CSRF)
    if( ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['login_username']) && isset($_POST['login_password']) )
    {
        $username = $_POST['login_username'];
        $password = $_POST['login_password'];

        if( !LoginFormTokenValid() )
        {
            $error = $L['LOGIN_FORM_EXPIRED'] ?? 'The login form has expired; please log in again';
        }
        else if( LoginThrottled('account') )
        {
            $error = $L['LOGIN_THROTTLED'] ?? 'Too many failed logins; please try again later';
        }
        else if( is_string($username) && is_string($password) )
        {
            EnsurePasswordColumns();

            $account = $DB->Row('SELECT * FROM `tlx_accounts` WHERE `username`=?', array($username));

            // Always check a password hash, so an unknown username, or one linked to
            // LinkX, answers like a wrong password and in about the same time
            require_once("{$GLOBALS['BASE_DIR']}/includes/suite-login.php");
            $password_ok = PasswordCheck($password, $account ? (string)$account['password'] : LOGIN_DUMMY_HASH, $rehash);

            // Shared member login: an account linked to a LinkX member logs in only there.
            // Saying so here would tell anyone which usernames are linked.
            if( $account && $password_ok && !SuiteLoginRequired($account['username']) )
            {
                LoginSucceeded('account');

                if( $rehash )
                {
                    $DB->Update('UPDATE `tlx_accounts` SET `password`=? WHERE `username`=?', array(PasswordHash($password), $account['username']));
                }

                // Only allow active accounts to login
                if( $account['status'] == STATUS_ACTIVE )
                {
                    return StartAccountSession($account);
                }
                else
                {
                    $error = !empty($account['suspended']) ? $L['ACCOUNT_SUSPENDED'] : $L['ACCOUNT_PENDING'];
                }
            }
            else
            {
                LoginFailed('account');
                $error = SuiteLoginConfig() ? $L['INVALID_LOGIN_SUITE'] : $L['INVALID_LOGIN'];
            }
        }
    }
    else if( isset($_COOKIE['toplistxaccount']) && is_string($_COOKIE['toplistxaccount']) )
    {
        parse_str($_COOKIE['toplistxaccount'], $cookie);

        $username = $cookie['username'] ?? '';
        $token = $cookie['session'] ?? '';
        $session = null;

        if( is_string($username) && is_string($token) && $username !== '' && $token !== '' )
        {
            $session = $DB->Row('SELECT * FROM `tlx_account_logins` WHERE `username`=?', array($username));
        }

        if( $session && !empty($session['session']) && hash_equals((string)$session['session'], sha1($token)) && $session['session_start'] >= time() - ACCOUNT_SESSION_LENGTH )
        {
            $account = $DB->Row('SELECT * FROM `tlx_accounts` WHERE `username`=?', array($session['username']));

            if( $account && $account['status'] == STATUS_ACTIVE )
            {
                // Get user defined fields and merge with default partner data
                $user_fields = $DB->Row('SELECT * FROM `tlx_account_fields` WHERE `username`=?', array($account['username']));
                $account = array_merge($account, (array)$user_fields);

                return $account;
            }
            else
            {
                $error = !empty($account['suspended']) ? $L['ACCOUNT_SUSPENDED'] : $L['ACCOUNT_PENDING'];
            }
        }
        else
        {
            if( $session && $session['session_start'] < time() - ACCOUNT_SESSION_LENGTH )
            {
                $DB->Update('DELETE FROM `tlx_account_logins` WHERE `username`=?', array($session['username']));
            }

            $error = $L['EXPIRED_LOGIN'];
        }
    }

    tlxShAccountLogin(array($error));
    return FALSE;
}

function FormatSpaceSeparated($words)
{
    $words = str_replace(array('.', ',', '?', ';', ':', '(', ')', '{', '}', '*', '&', '%', '$', '#', '@', '!', '-'), ' ', $words);
    $words = preg_replace('/\s+/', ' ', $words);

    return join(' ', array_unique(explode(' ', $words)));
}

// Name servers of the URL's domain, from DNS (no shell). The host must be a
// plain host name, since site URLs come from sign-ups.
function GetNameServers($url)
{
    $nameservers = array();

    $parsed_url = is_string($url) ? @parse_url($url) : FALSE;

    if( $parsed_url === FALSE || !isset($parsed_url['host']) || !IsValidHostname($parsed_url['host']) || filter_var($parsed_url['host'], FILTER_VALIDATE_IP) !== FALSE )
    {
        return $nameservers;
    }

    $domain = preg_replace('~^www\.~i', '', strtolower($parsed_url['host']));

    // Walk up to the parent domain until one has NS records
    while( substr_count($domain, '.') >= 1 )
    {
        $records = @dns_get_record($domain, DNS_NS);

        if( is_array($records) )
        {
            foreach( $records as $record )
            {
                if( !empty($record['target']) )
                {
                    $nameservers[] = strtolower(rtrim($record['target'], '.'));
                }
            }
        }

        if( count($nameservers) )
        {
            break;
        }

        $domain = substr($domain, strpos($domain, '.') + 1);
    }

    return array_values(array_unique($nameservers));
}

// A plain host name (letters, digits, hyphens and underscores, with at least
// one dot) or an IPv4 address
function IsValidHostname($host)
{
    if( !is_string($host) || strlen($host) > 253 )
    {
        return FALSE;
    }

    if( filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== FALSE )
    {
        return TRUE;
    }

    return preg_match('~^[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9_])?(?:\.[a-z0-9_](?:[a-z0-9_-]{0,61}[a-z0-9_])?)+$~i', $host) === 1;
}

// An http or https URL with a plain host name, and no spaces or control characters
function IsValidHttpUrl($url)
{
    // No whitespace, control characters, or characters that end an HTML attribute or tag
    if( !is_string($url) || preg_match('~[\s\x00-\x1f\x7f"<>\\\\`]~', $url) )
    {
        return FALSE;
    }

    $parsed = @parse_url($url);

    if( $parsed === FALSE || !isset($parsed['scheme']) || !isset($parsed['host']) || !in_array(strtolower($parsed['scheme']), array('http', 'https')) )
    {
        return FALSE;
    }

    return IsValidHostname($parsed['host']);
}

function CheckBlacklistRating(&$rating, $full_check = FALSE)
{
    $checks = array('email' => array($rating['email']),
                    'url' => null,
                    'domain_ip' => null,
                    'submit_ip' => array($_SERVER['REMOTE_ADDR']),
                    'word' => array($rating['name'], $rating['comment']),
                    'html' => null,
                    'headers' => null,
                    'dns' => null);

    return CheckBlacklistGeneric($checks, $full_check);
}

function CheckBlacklistAccount(&$account, $full_check = FALSE)
{
    // Initialize gallery_url if not set (defaults to site_url)
    if( !isset($account['gallery_url']) )
        $account['gallery_url'] = isset($account['site_url']) ? $account['site_url'] : '';
    
    $checks = array('email' => array($account['email']),
                    'url' => array($account['site_url']),
                    'domain_ip' => array(GetIpFromUrl($account['gallery_url'])),
                    'submit_ip' => array($_SERVER['REMOTE_ADDR']),
                    'word' => array($account['title'], $account['description'], $account['keywords']),
                    'html' => array($account['html']),
                    'headers' => array($account['headers']),
                    'dns' => BlacklistHasType('dns') ? GetNameServers($account['site_url']) : array());

    return CheckBlacklistGeneric($checks, $full_check);
}

function LoadBlacklist()
{
    global $DB, $BL_CACHE;

    if( !is_array($BL_CACHE) )
    {
        $BL_CACHE = array();

        $result = $DB->Query('SELECT * FROM `tlx_blacklist`');
        while( $item = $DB->NextRow($result) )
        {
            $BL_CACHE[] = $item;
        }
        $DB->Free($result);
    }
}

// Whether the blacklist has any entries of a type, so lookups such as name
// servers are only made when something will be checked against them
function BlacklistHasType($type)
{
    global $BL_CACHE;

    LoadBlacklist();

    foreach( $BL_CACHE as $item )
    {
        if( $item['type'] == $type )
        {
            return TRUE;
        }
    }

    return FALSE;
}

function CheckBlacklistGeneric(&$checks, $full_check = FALSE)
{
    global $DB, $BL_CACHE;

    $found = array();

    LoadBlacklist();

    foreach( $BL_CACHE as $item )
    {
        $to_check = $checks[$item['type']];

        if( !$item['regex'] )
        {
            $item['value'] = preg_quote($item['value'], '~');
        }
        else
        {
            $item['value'] = preg_replace("%(?<!\\\)~%", '\\~', $item['value']);
        }

        if( is_array($to_check) )
        {
            foreach( $to_check as $check_item )
            {
                if( empty($check_item) )
                {
                    continue;
                }

                if( preg_match("~({$item['value']})~i", $check_item, $matches) )
                {
                    $item['match'] = $matches[1];
                    $found[] = $item;

                    if( !$full_check )
                    {
                        break;
                    }
                }
            }
        }

        if( !$full_check && count($found) )
        {
            break;
        }
    }

    if( count($found) )
    {
        return $found;
    }
    else
    {
        return FALSE;
    }
}

function CreateBindList(&$items)
{
    $bind_list = array();

    if( !is_array($items) )
    {
        $items = array($items);
    }

    for($i = 0; $i < count($items); $i++)
    {
        $bind_list[] = '?';
    }

    return join(',', $bind_list);
}

function CreateUserInsert($table, &$values, $columns = null)
{
    global $DB;

    $query = array('bind_list' => array(), 'binds' => array());

    if( $columns == null )
    {
        $columns = $DB->GetColumns($table);
    }

    foreach( $columns as $column )
    {
        $query['binds'][] = $values[$column];
        $query['bind_list'][] = '?';
    }

    $query['bind_list'] = join(',', $query['bind_list']);

    return $query;
}

function GetIpFromUrl($url)
{
    $parsed = parse_url($url);
    return gethostbyname($parsed['host']);
}

function ResolvePath($path)
{
    $path = explode('/', str_replace('//', '/', $path));

    for( $i = 0; $i < count($path); $i++ )
    {
        if( $path[$i] == '.' )
        {
            unset($path[$i]);
            $path = array_values($path);
            $i--;
        }
        elseif( $path[$i] == '..' AND ($i > 1 OR ($i == 1 AND $path[0] != '')) )
        {
            unset($path[$i]);
            unset($path[$i-1]);
            $path = array_values($path);
            $i -= 2;
        }
        elseif( $path[$i] == '..' AND $i == 1 AND $path[0] == '' )
        {
            unset($path[$i]);
            $path = array_values($path);
            $i--;
        }
        else
        {
            continue;
        }
    }

    return implode('/', $path);
}

function RelativeToAbsolute($start_url, $relative_url)
{
    if( preg_match('~^https?://~', $relative_url) )
    {
        return $relative_url;
    }

    $parsed = parse_url($start_url);
    $base_url = "{$parsed['scheme']}://{$parsed['host']}" . (!empty($parsed['port']) ? ":{$parsed['port']}" : "");
    $path = $parsed['path'] ?? '/';

    if( substr((string)$relative_url, 0, 1) == '/' )
    {
        return $base_url . ResolvePath($relative_url);
    }

    $path = preg_replace('~[^/]+$~', '', $path);

    return $base_url . ResolvePath($path . $relative_url);
}

class SelectBuilder
{
    var $query;
    var $binds = array();
    var $wheres = array();
    var $havings = array();
    var $orders = array();
    var $joins = array();
    var $error = FALSE;
    var $limit = null;
    var $group = null;
    var $order_string = null;
    var $errstr;

    function __construct($items, $table)
    {
        $this->query = "SELECT $items FROM `$table`";
    }

    function ProcessFieldName($field)
    {
        preg_match_all('~([a-z0-9_]+)([./+\-*])?~i', $field, $field_parts, PREG_SET_ORDER);
        $placeholders = array();
        $parts = array('placeholders' => '', 'binds' => array());

        foreach( $field_parts as $part )
        {
            $placeholders[] = '#';

            if( count($part) > 2 && isset($part[2]) )
            {
                $placeholders[] = $part[2];
            }

            $parts['binds'][] = $part[1];
        }

        $parts['placeholders'] = join('', $placeholders);

        return $parts;
    }

    function GeneratePiece($field, $operator, $value)
    {
        $piece = '';

        $field = $this->ProcessFieldName($field);

        switch($operator)
        {
        case ST_STARTS:
            $piece = "{$field['placeholders']} LIKE ?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = "$value%";
            break;

        case ST_MATCHES:
            $piece = "{$field['placeholders']}=?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = $value;
            break;

        case ST_NOT_MATCHES:
            $piece = "{$field['placeholders']}!=?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = $value;
            break;

        case ST_BETWEEN:
            list($min, $max) = explode(',', $value);

            $piece = "{$field['placeholders']} BETWEEN ? AND ?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = $min;
            $this->binds[] = $max;
            break;

        case ST_GREATER:
            $piece = "{$field['placeholders']} > ?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = $value;
            break;

        case ST_GREATER_EQ:
            $piece = "{$field['placeholders']} >= ?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = $value;
            break;

        case ST_LESS:
            $piece = "{$field['placeholders']} < ?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = $value;
            break;

        case ST_LESS_EQ:
            $piece = "{$field['placeholders']} <= ?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = $value;
            break;

        case ST_EMPTY:
            $piece = "({$field['placeholders']}='' OR {$field['placeholders']} IS NULL)";
            $this->binds = array_merge($this->binds, $field['binds'], $field['binds']);
            break;

        case ST_NOT_EMPTY:
            $piece = "({$field['placeholders']}!='' AND {$field['placeholders']} IS NOT NULL)";
            $this->binds = array_merge($this->binds, $field['binds'], $field['binds']);
            break;

        case ST_NULL:
            $piece = "{$field['placeholders']} IS NULL";
            $this->binds = array_merge($this->binds, $field['binds']);
            break;

        case ST_NOT_NULL:
            $piece = "{$field['placeholders']} IS NOT NULL";
            $this->binds = array_merge($this->binds, $field['binds']);
            break;

        case ST_IN:
            $items = array_unique(explode(',', $value));

            $piece = "{$field['placeholders']} IN (".CreateBindList($items).")";
            $this->binds = array_merge($this->binds, $field['binds'], $items);
            break;

        case ST_NOT_IN:
            $items = array_unique(explode(',', $value));

            $piece = "{$field['placeholders']} NOT IN (".CreateBindList($items).")";
            $this->binds = array_merge($this->binds, $field['binds'], $items);
            break;

        case ST_ANY:
            break;

        // 'contains' is the default
        default:
            $piece = "{$field['placeholders']} LIKE ?";
            $this->binds = array_merge($this->binds, $field['binds']);
            $this->binds[] = "%$value%";
            break;
        }

        return $piece;
    }

    function AddWhereString($clause)
    {
        $this->wheres[] = $clause;
    }

    function AddWhere($field, $operator, $value = '', $no_value = FALSE)
    {
        if( $no_value && $value == '' )
            return;

        $newpiece = $this->GeneratePiece($field, $operator, $value);

        if( !empty($newpiece) )
        {
            $this->wheres[] = $newpiece;
        }
    }

    function AddHaving($field, $operator, $value = '', $no_value = FALSE)
    {
        if( $no_value && $value == '' )
            return;

        $newpiece = $this->GeneratePiece($field, $operator, $value);

        if( !empty($newpiece) )
        {
            $this->havings[] = $newpiece;
        }
    }

    function AddHavingString($clause)
    {
        $this->havings[] = $clause;
    }

    function AddMultiWhere($fields, $operators, $values, $no_value = FALSE)
    {
        if( $no_value && count($value) < 1 )
            return;

        $ors = array();

        for( $i = 0; $i < count($fields); $i++ )
        {
            $newpiece = $this->GeneratePiece($fields[$i], $operators[$i], $values[$i]);

            if( !empty($newpiece) )
            {
                $ors[] = $newpiece;
            }
        }

        $this->wheres[] = "(" . join(' OR ', $ors) . ")";
    }

    function AddFulltextWhere($field, $value, $no_value = FALSE)
    {
        if( $no_value && $value == '' )
            return;

        $field_parts = explode(',', $field);
        $parts = array();

        foreach( $field_parts as $part )
        {
            $parts[] = '#';
            $this->binds[] = $part;
        }

        $this->wheres[] = 'MATCH('. join(',', $parts) .') AGAINST (? IN BOOLEAN MODE)';
        $this->binds[] = $value;
    }

    function AddOrder($field, $direction = 'ASC')
    {
        if( preg_match('~^RAND\(~', $field) )
        {
            $this->orders[] = $field;
        }
        else
        {
            $field = $this->ProcessFieldName((string)$field);

            // No field (an empty or made-up sort name): no order, rather than "ORDER BY  ASC"
            if( $field['placeholders'] === '' )
            {
                return;
            }

            if( $direction != 'ASC' && $direction != 'DESC' )
            {
                $direction = 'ASC';
            }

            $this->binds = array_merge($this->binds, $field['binds']);
            $this->orders[] = "{$field['placeholders']} $direction";
        }
    }

    function SetOrderString($string, &$fields)
    {
        foreach( $fields as $field )
        {
            $string = str_replace($field, "`$field`", $string);
        }

        $this->order_string = $string;
    }

    function AddJoin($left_table, $right_table, $join, $field)
    {
        $join_type = empty($join) ? 'INNER' : $join;
        $this->joins[] = "$join_type JOIN `$right_table` ON `$right_table`.`$field`=`$left_table`.`$field`";
    }

    function AddGroup($field)
    {
        $field = $this->ProcessFieldName($field);
        $this->group = '`' . join('`.`', $field['binds']) . '`';
    }

    function SetLimit($limit)
    {
        $this->limit = $limit;
    }

    function Generate()
    {
        $select = $this->query;

        if( count($this->joins) )
        {
            $select .= " " . join(' ', $this->joins);
        }

        if( count($this->wheres) )
        {
            $select .= " WHERE " . join(' AND ', $this->wheres);
        }

        if( isset($this->group) )
        {
            $select .= " GROUP BY " . $this->group;
        }

        if( count($this->havings) )
        {
            $select .= " HAVING " . join(' AND ', $this->havings);
        }

        if( isset($this->order_string) )
        {
            $select .= " ORDER BY " . $this->order_string;
        }
        else if( count($this->orders) )
        {
            $select .= " ORDER BY " . join(',', $this->orders);
        }

        if( isset($this->limit) )
        {
            $select .= " LIMIT {$this->limit}";
        }

        return $select;
    }
}


class UpdateBuilder extends SelectBuilder
{
    var $table;
    var $updates = array();

    function __construct($table)
    {
        $this->table = $table;
    }

    function AddSet($field, $value)
    {
        $field = $this->ProcessFieldName($field);

        $this->updates[] = "{$field['placeholders']}=?";
        $this->binds = array_merge($this->binds, $field['binds']);
        $this->binds[] = $value;
    }

    function Generate()
    {
        $select = "UPDATE {$this->table} ";

        if( count($this->joins) )
        {
            $select .= " " . join(' ', $this->joins);
        }

        $select .= " SET " . join(' ', $this->updates);

        if( count($this->wheres) )
        {
            $select .= " WHERE " . join(' AND ', $this->wheres);
        }

        return $select;
    }
}
// ---------------------------------------------------------------------------
// Passwords, login limits, cookies and random tokens
// ---------------------------------------------------------------------------

// Failed logins allowed from one IP address within the window (seconds)
define('LOGIN_FAILURE_LIMIT', 10);
define('LOGIN_FAILURE_WINDOW', 900);

// Account sessions end this many seconds after login
define('ACCOUNT_SESSION_LENGTH', 86400);

function PasswordHash($password)
{
    return password_hash((string)$password, PASSWORD_DEFAULT);
}

// Check a password against a password_hash() hash or a legacy unsalted SHA-1
// hash; $rehash is set when the stored hash should be replaced
// A bcrypt hash of a random password nobody knows: checked when a login names no
// account, so that answer takes as long as a wrong password
define('LOGIN_DUMMY_HASH', '$2y$12$ydVjOpLzByfVeDbDYC5..Omr7NNzyZNtSaohnJWIFyKuSvSbPNChq');

function PasswordCheck($password, $stored, &$rehash)
{
    $rehash = FALSE;

    if( !is_string($password) || !is_string($stored) || $stored === '' )
    {
        return FALSE;
    }

    if( preg_match('~^[0-9a-f]{40}$~i', $stored) )
    {
        $rehash = hash_equals(strtolower($stored), sha1($password));
        return $rehash;
    }

    if( !password_verify($password, $stored) )
    {
        return FALSE;
    }

    $rehash = password_needs_rehash($stored, PASSWORD_DEFAULT);

    return TRUE;
}

// Older installs store passwords in CHAR(40) columns, too short for
// password_hash(); widen them once
function EnsurePasswordColumns()
{
    global $DB;
    static $done = FALSE;

    if( $done )
    {
        return;
    }

    foreach( array('tlx_administrators' => 'NOT NULL', 'tlx_accounts' => 'NULL') as $table => $null )
    {
        $column = $DB->Row("SHOW COLUMNS FROM `$table` LIKE 'password'");

        if( $column && preg_match('~char\(40\)~i', $column['Type']) )
        {
            $DB->Update("ALTER TABLE `$table` MODIFY `password` VARCHAR(255) $null");
        }
    }

    $done = TRUE;
}

function LoginFailureFile($scope)
{
    $dir = "{$GLOBALS['BASE_DIR']}/data/login_failures";

    if( !is_dir($dir) )
    {
        @mkdir($dir, 0700);
    }

    return "$dir/" . sha1($scope . '|' . ($_SERVER['REMOTE_ADDR'] ?? ''));
}

function LoginFailureTimes($scope)
{
    $file = LoginFailureFile($scope);
    $times = array();

    if( is_file($file) )
    {
        foreach( explode("\n", (string)@file_get_contents($file)) as $time )
        {
            if( ctype_digit($time) && $time > time() - LOGIN_FAILURE_WINDOW )
            {
                $times[] = $time;
            }
        }
    }

    return $times;
}

// Whether this IP address has failed to log in too often recently
function LoginThrottled($scope)
{
    return count(LoginFailureTimes($scope)) >= LOGIN_FAILURE_LIMIT;
}

function LoginFailed($scope)
{
    $times = LoginFailureTimes($scope);
    $times[] = time();
    @file_put_contents(LoginFailureFile($scope), join("\n", $times), LOCK_EX);
}

function LoginSucceeded($scope)
{
    @unlink(LoginFailureFile($scope));
}

function RequestIsHttps()
{
    return (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') || ($_SERVER['SERVER_PORT'] ?? '') == 443;
}

// Cookie that scripts cannot read, not sent on cross-site requests, and only
// sent over HTTPS when the page uses it
function SetSecureCookie($name, $value, $expires, $path = '/', $domain = '')
{
    setcookie($name, $value, array('expires' => $expires,
                                   'path' => $path,
                                   'domain' => (string)$domain,
                                   'secure' => RequestIsHttps(),
                                   'httponly' => TRUE,
                                   'samesite' => 'Lax'));
}

// The account login form carries a token that must match a cookie of this site
// (double submit), so another site cannot log a visitor in to an account of its
// choosing (login CSRF). On HTTPS the __Host- prefix keeps other sites under the
// same domain from setting that cookie.
function LoginFormCookieName()
{
    return RequestIsHttps() ? '__Host-toplistx_login' : 'toplistx_login';
}

// The token for the login form, set as a cookie if the visitor has none yet
function LoginFormToken()
{
    $name = LoginFormCookieName();
    $token = $_COOKIE[$name] ?? '';

    if( !is_string($token) || !preg_match('~^[0-9a-f]{64}$~', $token) )
    {
        $token = RandomToken(32);
        setcookie($name, $token, array('expires' => 0,
                                       'path' => '/',
                                       'secure' => RequestIsHttps(),
                                       'httponly' => TRUE,
                                       'samesite' => 'Lax'));
        $_COOKIE[$name] = $token;
    }

    return $token;
}

function LoginFormTokenValid()
{
    $cookie = $_COOKIE[LoginFormCookieName()] ?? '';
    $posted = $_POST['login_token'] ?? '';

    return is_string($cookie) && is_string($posted) && preg_match('~^[0-9a-f]{64}$~', $cookie) && hash_equals($cookie, $posted);
}

// Hex string from a cryptographically secure source
function RandomToken($bytes = 20)
{
    return bin2hex(random_bytes($bytes));
}
?>
