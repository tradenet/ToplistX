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

define('ToplistX', TRUE);

// The includes below are relative to the admin folder (also for "php admin/patch.php")
chdir(__DIR__);

require_once('../includes/common.php');
require_once('includes/functions.php');
require_once("{$GLOBALS['BASE_DIR']}/includes/mysql.class.php");

$DB = new DB($C['db_hostname'], $C['db_username'], $C['db_password'], $C['db_name']);
$DB->Connect();

// Schema changes may only be run by a logged-in administrator (or from the command line)
if( php_sapi_name() != 'cli' )
{
    require_once("{$GLOBALS['BASE_DIR']}/includes/template.class.php");

    if( ValidLogin() !== TRUE )
    {
        http_response_code(403);
        echo "Access denied: log in to the control panel as an administrator first, then load this page again.";
        exit;
    }

    VerifyAdministrator();

    // Changes run only from the confirmation form, with the CSRF token
    if( ($_SERVER['REQUEST_METHOD'] ?? '') != 'POST' || !CsrfValid('tlxPatch') )
    {
        header('Cache-Control: no-store');
        echo "<!DOCTYPE html>\n<html><head><title>ToplistX database update</title></head><body style=\"font-family: Tahoma, sans-serif; font-size: 10pt;\">\n" .
             "<p>This updates the ToplistX database to match the installed version. It is safe to run more than once.</p>\n" .
             "<form method=\"POST\" action=\"patch.php\">\n" .
             "<input type=\"hidden\" name=\"csrf_token\" value=\"" . htmlspecialchars(CsrfToken()) . "\" />\n" .
             "<button type=\"submit\">Update database</button>\n</form>\n</body></html>\n";
        exit;
    }
}

// Check consistency of last_updates
$last_updates = @unserialize((string)GetValue('last_updates'), array('allowed_classes' => FALSE));
if( !is_array($last_updates) ) $last_updates = array();
$last_updates += array('hourly' => null, 'daily' => null);

if( $DB->Count('SELECT COUNT(*) FROM `tlx_daily_stats` WHERE `date_stats`=?', array($last_updates['daily'])) )
{
    // Update the daily value
    $today = gmdate('Y-m-d', TIME_NOW);
    $last_updates['daily'] = $today;
    StoreValue('last_updates', serialize($last_updates));
}


// Load table data
IniParse("{$GLOBALS['BASE_DIR']}/includes/tables.php", $table_defs, TRUE);

// Load existing tables
$tables = $DB->GetTables();


// Create the tlx_account_ranks table
if( !isset($tables['tlx_account_ranks']) )
{
    $DB->Update("CREATE TABLE IF NOT EXISTS `tlx_account_ranks` ( {$table_defs['tlx_account_ranks']} ) " . TABLE_OPTIONS);
}


// Create the tlx_account_ranks table
if( !isset($tables['tlx_account_category_ranks']) )
{
    $DB->Update("CREATE TABLE IF NOT EXISTS `tlx_account_category_ranks` ( {$table_defs['tlx_account_category_ranks']} ) " . TABLE_OPTIONS);
}


// Update the tlx_categories table
$columns = $DB->GetColumns('tlx_categories', TRUE);
if( !isset($columns['page_url']) )
{
    $DB->Update('ALTER TABLE `tlx_categories` ADD COLUMN `page_url` TEXT AFTER `forward_url`');
}

// Update the tlx_daily_stats table
$columns = $DB->GetColumns('tlx_daily_stats', TRUE);
if( !isset($columns['clicks']) )
{
    $DB->Update('ALTER TABLE `tlx_daily_stats` ADD COLUMN `clicks` INT UNSIGNED NOT NULL');
}


// Update the tlx_ip_log_ratings table
$columns = $DB->GetColumns('tlx_ip_log_ratings', TRUE);
if( !isset($columns['last_rating']) )
{
    $DB->Update('DROP TABLE `tlx_ip_log_ratings`');
    $DB->Update("CREATE TABLE IF NOT EXISTS `tlx_ip_log_ratings` ( {$table_defs['tlx_ip_log_ratings']} ) " . TABLE_OPTIONS);
}


// Update the tlx_accounts table
$columns = $DB->GetColumns('tlx_accounts', TRUE);
if( !isset($columns['last_rank']) )
{
    $DB->Update('ALTER TABLE `tlx_accounts` ADD COLUMN `last_rank` INT AFTER `category_id`');
    $DB->Update('ALTER TABLE `tlx_accounts` ADD COLUMN `last_category_rank` INT AFTER `last_rank`');
}


// Insert values into tlx_skim_ratio if they don't already exist
if( $DB->Count('SELECT COUNT(*) FROM `tlx_skim_ratio`') < 1 )
{
    $DB->Update('INSERT INTO `tlx_skim_ratio` VALUES (0,0)');
}


// Convert tables to InnoDB with utf8mb4_unicode_ci (MariaDB 12; SUITE-PLAN.md DB track).
// Safe to run again. Tables in another character set are left for a manual check.
$conversion = ConvertTablesToInnoDB();
if( count($conversion['converted']) )
{
    echo "Converted to InnoDB (and to utf8mb4_unicode_ci where safe): " . htmlspecialchars(join(', ', $conversion['converted'])) . "<br />";
}
if( count($conversion['charset_skipped']) )
{
    echo "WARNING: these tables use another character set and were not converted to utf8mb4; " .
         "check their text for wrongly stored characters before converting them: " .
         htmlspecialchars(join(', ', $conversion['charset_skipped'])) . "<br />";
}

$DB->Disconnect();


echo "Patching has been completed successfully";

?>