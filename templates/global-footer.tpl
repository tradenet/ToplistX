{* Ad spot: General Settings > Footer Ad HTML; nothing when that is empty *}
<div id="footer-ad" align="center" style="margin-top: 12px;">{if !empty($config.footer_ad)}{$config.footer_ad}{/if}</div>
</div>

</div>

<div id="footer">
{assign var=$year value="Y"}
&copy; {$year|date::$t_timestamp} {$config.domain|htmlspecialchars} &middot; <a href="/privacy.html">Terms &amp; Privacy</a>
</div>

</body>
</html>