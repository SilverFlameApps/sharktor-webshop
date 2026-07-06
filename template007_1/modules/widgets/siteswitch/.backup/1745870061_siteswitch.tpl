{* siteswitch.tpl - toggles between two pre-written sites *}

{* Define your two sites here *}
{assign var="siteUK_url" value="https://shop103401.mywebshop.io/?store=3&lang=UK3"}
{assign var="siteUK_label" value=" Next Level Cozy"}
{assign var="siteUK_logo" value="assets/images/nlc_fav.png"}
{assign var="siteDK_url" value="https://shop103401.mywebshop.io/?store=3&lang=DK3"}
{assign var="siteDK_label" value=" Next Level Cozy"}
{assign var="siteDK_logo" value="assets/images/nlc_fav.png"}

{* Current host detection (adjust accordingly) *}
{assign var="currentHost" value="shop103401.mywebshop.io"}

{* Determine alternate site *}
{if $general.languageIso639 == 'en'}
    {assign var="other_url" value=$siteUK_url}
    {assign var="other_label" value=$siteUK_label}
    {assign var="other_logo" value=$siteUK_logo}
{else}
    {assign var="other_url" value=$siteDK_url}
    {assign var="other_label" value=$siteDK_label}
    {assign var="other_logo" value=$siteDK_logo}
{/if}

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