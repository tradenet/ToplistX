<?php
// Member account signup, shared by the signup page (accounts.php?r=accountadd) and the
// suite API's create_account, so both apply the same checks, blacklist, approval
// queue and e-mails. Needs includes/common.php, the database and Template loaded.

require_once("{$GLOBALS['BASE_DIR']}/includes/http.class.php");
require_once("{$GLOBALS['BASE_DIR']}/includes/validator.class.php");

/**
 * Check the signup fields and, unless $options['dry_run'], create the account.
 *
 * $data     the form fields; filled in on the way (domain, banner size, status, category)
 * $t        the template object; on success it holds what the result page and e-mails show
 * $options  'dry_run'         check everything but create nothing and send nothing
 *           'captcha'         check the Turnstile token (the signup page; not the API)
 *           'suite_member_id' the suite member ID to store with the account (32 hex)
 *
 * Returns the error messages; none means the account was created (or would be).
 */
function AccountSignup(array &$data, $t, array $options = array()): array
{
    global $C, $DB, $L, $IMAGE_EXTENSIONS;

    $dry_run = !empty($options['dry_run']);

    // Text fields must be strings; a missing field, or one sent as an array, is empty
    foreach( array('keywords', 'banner_url', 'confirm_password', 'category_id', 'username', 'password', 'email',
                   'site_url', 'title', 'description') as $field )
    {
        if( !isset($data[$field]) || !is_scalar($data[$field]) ) $data[$field] = '';
        $data[$field] = (string)$data[$field];
    }
    $data['html'] = '';
    $data['headers'] = '';
    $data['banner_url_local'] = ''; // set below only for a banner hosted here
    $data['banner_width'] = (int)($data['banner_width'] ?? 0);
    $data['banner_height'] = (int)($data['banner_height'] ?? 0);

    $fields =& GetUserAccountFields($data);
    foreach( $fields as $field )
    {
        if( !isset($data[$field['name']]) || !is_scalar($data[$field['name']]) ) $data[$field['name']] = '';
    }

    // Get domain
    $parsed_url = parse_url($data['site_url']);
    $data['domain'] = preg_replace('~^www\.~', '', is_array($parsed_url) ? ($parsed_url['host'] ?? '') : '');

    $v = new Validator();

    // Get the selected category and its limits
    $category = $DB->Row('SELECT * FROM `tlx_categories` WHERE `category_id`=? AND `hidden`=0', array($data['category_id']));
    if( $category )
    {
        $C['min_desc_length'] = $category['desc_min_length'];
        $C['max_desc_length'] = $category['desc_max_length'];
        $C['min_title_length'] = $category['title_min_length'];
        $C['max_title_length'] = $category['title_max_length'];
        $C['banner_max_width'] = $category['banner_max_width'];
        $C['banner_max_height'] = $category['banner_max_height'];
        $C['banner_max_bytes'] = $category['banner_max_bytes'];
        $C['allow_redirect'] = $category['allow_redirect'];
    }
    else
    {
        $v->SetError($L['INVALID_CATEGORY']);
    }

    // See if username is taken
    if( $DB->Count('SELECT COUNT(*) FROM `tlx_accounts` WHERE `username`=?', array($data['username'])) > 0 )
    {
        $v->SetError($L['USERNAME_TAKEN']);
    }

    // Check for duplicate account information
    if( $DB->Count('SELECT COUNT(*) FROM `tlx_accounts` WHERE `site_url`=? OR `email`=? OR `domain`=?', array($data['site_url'], $data['email'], $data['domain'])) > 0 )
    {
        $v->SetError($L['EXISTING_ACCOUNT']);
    }

    $v->Register($data['username'], V_LENGTH, $L['USERNAME_LENGTH'], '4,32');
    $v->Register($data['username'], V_ALPHANUM, $L['INVALID_USERNAME']);
    $v->Register($data['password'], V_LENGTH, $L['PASSWORD_LENGTH'], '4,9999');
    $v->Register($data['email'], V_EMAIL, $L['INVALID_EMAIL']);
    $v->Register($data['site_url'], V_URL, sprintf($L['INVALID_URL'], $L['SITE_URL']));
    $v->Register($data['password'], V_NOT_EQUALS, $L['USERNAME_IS_PASSWORD'], $data['username']);
    $v->Register($data['password'], V_EQUALS, $L['PASSWORDS_DONT_MATCH'], $data['confirm_password']);

    if( !IsEmptyString($data['banner_url']) )
    {
        $v->Register($data['banner_url'], V_URL, sprintf($L['INVALID_URL'], $L['BANNER_URL']));
    }

    // Format keywords and check number
    if( $C['allow_keywords'] )
    {
        $data['keywords'] = FormatSpaceSeparated($data['keywords']);
        $keywords = explode(' ', $data['keywords']);
        $v->Register(count($keywords), V_LESS_EQ, sprintf($L['MAXIMUM_KEYWORDS'], $C['max_keywords']), $C['max_keywords']);
    }
    else
    {
        $data['keywords'] = null;
    }

    // Verify captcha code
    if( !empty($options['captcha']) && $C['account_add_captcha'] )
    {
        VerifyCaptcha($v, 'toplistx-signup');
    }

    // Initial validation
    if( !$v->Validate() )
    {
        return $v->GetErrors();
    }

    // Check if the site URL is working
    $http = new Http();
    if( $http->Get($data['site_url'], $C['allow_redirect']) )
    {
        $data['html'] = $http->body;
        $data['headers'] = $http->raw_response_headers;
    }
    else
    {
        $v->SetError(sprintf($L['BROKEN_URL'], $data['site_url'], $http->errstr));
    }

    // Check the blacklist
    $blacklisted = CheckBlacklistAccount($data);
    if( $blacklisted !== FALSE )
    {
        $v->SetError(sprintf(($blacklisted[0]['reason'] ? $L['BLACKLISTED_REASON'] : $L['BLACKLISTED']), $blacklisted[0]['match'], $blacklisted[0]['reason']));
    }

    // Check site title and description length
    $v->Register($data['title'], V_LENGTH, sprintf($L['TITLE_LENGTH'], $C['min_title_length'], $C['max_title_length']), "{$C['min_title_length']},{$C['max_title_length']}");
    $v->Register($data['description'], V_LENGTH, sprintf($L['DESCRIPTION_LENGTH'], $C['min_desc_length'], $C['max_desc_length']), "{$C['min_desc_length']},{$C['max_desc_length']}");


    // Validation of user defined fields
    foreach($fields as $field)
    {
        if( $field['on_create'] )
        {
            if( $field['required_create'] )
            {
                $v->Register($data[$field['name']], V_EMPTY, sprintf($L['REQUIRED_FIELD'], $field['label']));
            }

            if( !IsEmptyString($data[$field['name']]) && $field['validation'] )
            {
                $v->Register($data[$field['name']], $field['validation'], $field['validation_message'], $field['validation_extras']);
            }
        }
    }


    // Download banner to check size
    $banner_file = null;
    if( !IsEmptyString($data['banner_url']) && ($C['download_banners'] || $C['host_banners']) )
    {
        $http = new Http();

        if( $http->Get($data['banner_url'], TRUE, $data['site_url']) )
        {
            $banner_file = SafeFilename("{$C['banner_dir']}/{$data['username']}.jpg", FALSE);
            FileWrite($banner_file, $http->body);

            $banner_info = @getimagesize($banner_file);

            if( $banner_info !== FALSE )
            {
                $data['banner_width'] = $banner_info[0];
                $data['banner_height'] = $banner_info[1];

                if( filesize($banner_file) > $C['banner_max_bytes'] )
                {
                    $v->SetError(sprintf($L['BAD_BANNER_BYTES'], $C['banner_max_bytes']));
                }

                if( $C['host_banners'] )
                {
                    if( isset($IMAGE_EXTENSIONS[$banner_info[2]]) )
                    {
                        $banner_ext = strtolower($IMAGE_EXTENSIONS[$banner_info[2]]);

                        if( $banner_ext != 'jpg' )
                        {
                            $new_file = preg_replace('~\.jpg$~', ".$banner_ext", $banner_file);
                            rename($banner_file, $new_file);
                            $banner_file = $new_file;
                        }

                        $data['banner_url_local'] = "{$C['banner_url']}/{$data['username']}.$banner_ext";
                    }
                    else
                    {
                        $v->SetError($L['BAD_BANNER_IMAGE']);
                    }
                }
                else
                {
                    @unlink($banner_file);
                    $banner_file = null;
                }
            }
            else
            {
                $v->SetError($L['BAD_BANNER_IMAGE']);
            }
        }
        else
        {
            $v->SetError(sprintf($L['BROKEN_URL'], $data['banner_url'], $http->errstr));
        }
    }

    // Check banner dimensions
    if( $data['banner_width'] > $C['banner_max_width'] || $data['banner_height'] > $C['banner_max_height'] )
    {
        $v->SetError(sprintf($L['BAD_BANNER_SIZE'], $C['banner_max_width'], $C['banner_max_height']));
    }


    // Force banner dimensions
    if( $C['banner_force_size'] )
    {
        $data['banner_width'] = $C['banner_max_width'];
        $data['banner_height'] = $C['banner_max_height'];
    }

    $valid = $v->Validate();
    if( !$valid || $dry_run )
    {
        if( !empty($banner_file) )
        {
            @unlink($banner_file);
        }

        return $valid ? array() : $v->GetErrors();
    }


    $data['status'] = STATUS_ACTIVE;
    $email_template = 'email-account-added.tpl';
    if( $C['confirm_accounts'] )
    {
        $data['status'] = STATUS_UNCONFIRMED;
        $email_template = 'email-account-confirm.tpl';
        $confirm_id = RandomToken(16);
        $t->assign('confirm_url', "{$C['install_url']}/accounts.php?r=confirm&id=$confirm_id");

        $DB->Update('INSERT INTO `tlx_account_confirms` VALUES (?,?,?)',
                    array($data['username'],
                          $confirm_id,
                          MYSQL_NOW));
    }
    else if( $C['review_new_accounts'] )
    {
        $data['status'] = STATUS_PENDING;
        $email_template = 'email-account-pending.tpl';
    }


    // Add account information
    EnsurePasswordColumns();
    $DB->Update('INSERT INTO `tlx_accounts` VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                array($data['username'],
                      $data['email'],
                      $data['site_url'],
                      $data['domain'],
                      $data['banner_url'],
                      $data['banner_url_local'],
                      $data['banner_height'],
                      $data['banner_width'],
                      $data['title'],
                      $data['description'],
                      $data['keywords'],
                      MYSQL_NOW,
                      ($data['status'] == STATUS_ACTIVE ? MYSQL_NOW : null),
                      MYSQL_NOW,
                      PasswordHash($data['password']),
                      $C['return_percent'],
                      $data['status'],
                      0,
                      0,
                      0,
                      $data['category_id'],
                      null,
                      null,
                      0,
                      0,
                      0,
                      null,
                      null));

    // Create stats tracking data
    $stats_data = array_merge(array($data['username']), array_fill(0, 127, 0));
    $DB->Update('INSERT INTO `tlx_account_hourly_stats` VALUES (' . CreateBindList($stats_data) . ')', $stats_data);


    // Insert user defined database fields
    $query_data = CreateUserInsert('tlx_account_fields', $data);
    $DB->Update('INSERT INTO `tlx_account_fields` VALUES ('.$query_data['bind_list'].')', $query_data['binds']);

    // The suite member ID, for the suite's shared member login
    if( !empty($options['suite_member_id']) )
    {
        EnsureSuiteMembersTable();
        $DB->Update('REPLACE INTO `tlx_suite_members` VALUES (?,?,?)', array($data['username'], $options['suite_member_id'], MYSQL_NOW));
    }


    // Assign template values
    $data['category'] = $category['name'];
    $t->assign_by_ref('account', $data);
    $t->assign_by_ref('user_fields', $fields);
    $t->assign('tracking_url', ($C['tracking_mode'] == 'unique_link' ? "{$C['in_url']}?id={$data['username']}" : $C['in_url']));

    // Send e-mail to account submitter
    if( $C['confirm_accounts'] || $C['email_new_accounts'] )
    {
        SendMail($data['email'], $email_template, $t);
    }

    // Send e-mail to administrators
    $administrators =& $DB->FetchAll('SELECT * FROM `tlx_administrators`');
    foreach( $administrators ?: array() as $administrator )
    {
        if( $administrator['notifications'] & E_ACCOUNT_ADDED )
        {
            SendMail($administrator['email'], 'email-admin-account-added.tpl', $t);
        }
    }

    return array();
}

/**
 * What a signup form elsewhere (LinkX's central signup) needs to ask for: whether signups
 * are open, the categories, the custom fields and the length limits.
 */
function AccountSignupForm(): array
{
    global $C, $DB;

    $categories = array();
    foreach( $DB->FetchAll('SELECT * FROM `tlx_categories` WHERE `hidden`=0 ORDER BY `name`') ?: array() as $category )
    {
        $categories[] = array('id' => (string)$category['category_id'], 'name' => $category['name'],
                              'title_length' => array((int)$category['title_min_length'], (int)$category['title_max_length']),
                              'description_length' => array((int)$category['desc_min_length'], (int)$category['desc_max_length']));
    }

    $fields = array();
    foreach( GetUserAccountFields(array()) as $field )
    {
        if( !$field['on_create'] )
        {
            continue;
        }

        $value = null;
        if( $field['type'] == FT_CHECKBOX && preg_match('/value\s*=\s*["\']?([^\'"]+)\s?/i', (string)$field['tag_attributes'], $matches) )
        {
            $value = trim($matches[1]);
        }

        $fields[] = array('name' => $field['name'],
                          'label' => $field['label'],
                          'type' => strtolower($field['type']),
                          'options' => $field['type'] == FT_SELECT ? array_map('trim', explode(',', (string)$field['options'])) : array(),
                          'value' => $value,
                          'required' => (bool)$field['required_create']);
    }

    // Without a category nobody can sign up (the signup form requires one)
    return array('open' => $C['accounts_status'] != 'closed' && count($categories) > 0,
                 'categories' => $categories,
                 'fields' => $fields,
                 'keywords' => $C['allow_keywords'] ? (int)$C['max_keywords'] : 0,
                 'username' => array('length' => array(4, 32), 'pattern' => '^[A-Za-z0-9]+$'),
                 'after_signup' => $C['confirm_accounts'] ? 'confirm_email' : ($C['review_new_accounts'] ? 'review' : 'active'));
}
