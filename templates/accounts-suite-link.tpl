{assign var=$page_title value="Link Your Account"}
{include filename="global-header.tpl"}

<br />
<br />

<table cellspacing="0" cellpadding="0" width="100%" class="table-header">
<tr>
<td class="table-header-l">
</td>
<td>
<b>Link Your Account to LinkX</b>
</td>
<td class="table-header-r">
</td>
</tr>
</table>


<form method="POST" action="{$config.install_url}/suite-login.php">

<div class="table-border">
<table cellspacing="1" cellpadding="5" width="100%" class="rows">
{* Display any errors encountered during the login process *}
{if $errors}
<tr>
<td colspan="2" style="padding-bottom: 5px;">
<div class="error">
Please fix the following errors:<br />
<ol style="margin: 2px; padding-left: 23px; margin-top: 5px;">
{foreach var=$error from=$errors}
<li> {$error|htmlspecialchars}<br />
{/foreach}
</ol>
</div>
</td>
</tr>
{/if}


<tr>
<td colspan="2">
You are logged in on LinkX as <b>{$linkx_username|htmlspecialchars}</b>, but no account here is linked to it yet.
If you already have an account here, log in to it once with its own username and password to link it.
From then on, you log in to it through LinkX, with your LinkX password.
</td>
</tr>

<tr>
<td width="35%" align="right">
<b>Username</b>
</td>
<td>
<input type="text" size="30" name="login_username" value="{$login.login_username|htmlspecialchars}" />
</td>
</tr>

<tr>
<td width="35%" align="right">
<b>Password</b>
</td>
<td>
<input type="password" size="30" name="login_password" value="" />
</td>
</tr>

<tr>
<td align="center" colspan="2">
<button type="submit">Link Account</button>
</td>
</tr>


</table>
</div>

</form>


{include filename="global-footer.tpl"}