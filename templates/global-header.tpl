<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="en" lang="en">
<head>
  <meta http-equiv="Content-Type" content="text/html; charset=ISO-8859-1" />
  <script type="text/javascript" src="{$config.install_url}/includes/jquery.js"></script>
  <script type="text/javascript" src="{$config.install_url}/includes/interface.js"></script>
  <link rel="stylesheet" type="text/css" href="{$config.install_url}/templates/style.css?v=2" />
  {* head_items is application-controlled HTML injection point - do not escape *}
  {$head_items}
  <title>Toplist - {$page_title|htmlspecialchars}</title>
  <script language="JavaScript" type="text/javascript">
  var new_search = false;
  function searchSubmit()
  {
      if( new_search )
      {
          $('#p').val('1');
      }
  }
  </script>
  {* Adults-only warning and RTA label: suite-ui/README.md in the NetPanel repo *}
  <meta name="rating" content="RTA-5042-1996-1400-1577-RTA" />
  <script type="text/javascript" charset="utf-8" src="{$config.install_url}/includes/age-gate.js"></script>
</head>
<body>

{include filename="global-tabs.tpl"}

<div id="search-bar">
<form action="{$config.install_url}/search.php" method="post" id="search_form" onsubmit="searchSubmit()">
<input type="text" name="s" size="30" value="{$search_term|htmlspecialchars}" onchange="new_search = true;" />
{if !is_array($categories)}
{categories var=$categories}
{/if}
{if count($categories)}
<select name="c">
  <option value="0">All Categories</option>
{foreach var=$category from=$categories}
  <option value="{$category.category_id|htmlspecialchars}">{$category.name|htmlspecialchars}</option>
{/foreach}
</select>
{/if}
<input type="hidden" name="p" id="p" value="{$page|htmlspecialchars}" />
<input type="hidden" name="pp" value="{$per_page|htmlspecialchars}" />
<input type="submit" value="Search" class="button" />
</form>
</div>

<div id="content">

<div id="breadcrumbs"><a href="/">Home</a> &rsaquo; <a href="{$config.install_url}/">Toplist</a>{if $page_title} &rsaquo; {$page_title|htmlspecialchars}{/if}</div>
{* Ad spot: General Settings > Header Ad HTML; nothing when that is empty *}
{if !empty($config.header_ad)}<div id="header-ad" align="center" style="margin: 12px 0;">{$config.header_ad}</div>{/if}

<br />