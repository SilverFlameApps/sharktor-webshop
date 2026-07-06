{* siteswitch.tpl - toggles between two pre-written sites *}

{assign var="templateURLDK" value=$template.settings.SETTINGS_SWITCH_SITE_DK}
{assign var="templateURLEN" value=$template.settings.SETTINGS_SWITCH_SITE_EN}
{* Define your two sites here *}
{assign var="siteB_url" value="https://shop103401.mywebshop.io/"}
{assign var="siteB_label" value=" Next Level Cozy"}
{assign var="siteB_logo" value="assets/images/nlc_fav.png"}
{assign var="siteA_url" value="https://shop103401.mywebshop.io/"}
{assign var="siteA_label" value=" SharktorBrewing"}
{assign var="siteA_logo" value="assets/images/sh_fav.png"}

$base_url = 'https://shop103401.mywebshop.io/';
$linkDK = $base_url . '?' . $templateURLDK;
$linkEN = $base_url . '?' . $templateURLEN;

{* Current host detection (adjust accordingly) *}
{assign var="currentHost" value="shop103401.mywebshop.io"}

{* Determine alternate site 
{if $currentHost eq "shop103401.mywebshop.io"}
    {assign var="other_url" value=$siteA_url}
    {assign var="other_label" value=$siteA_label}
    {assign var="other_logo" value=$siteA_logo}
{/if}*}

{* Determine alternate site *}
{if $general.languageIso639 == 'da'}
    {assign var="other_url" value=$linkEN}
{else}
    {assign var="other_url" value=$linkDK}
{/if}
{assign var="other_label" value=$siteA_label}
{assign var="other_logo" value=$siteA_logo}

<div class="site-switch-dropdown">
  {include file='modules/widgets/logo/logo.tpl'}
  <a href="#" class="site-switch-toggle" aria-haspopup="true" aria-expanded="false">
    <i class="icon-switch"></i>
  </a>
  <ul class="site-switch-menu" role="menu">
    <li role="menuitem">
      <a href="{$other_url}">
        <img src="{$template.cdn}/{locateFile file=$other_logo}" alt="{$other_label} logo" class="site-switch-menu-logo" />
        <span class="site-switch-menu-label">{$other_label}</span>
      </a>
    </li>
  </ul>
</div>