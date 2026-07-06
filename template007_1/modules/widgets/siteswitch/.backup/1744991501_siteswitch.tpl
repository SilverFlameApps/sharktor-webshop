{* siteswitch.tpl - toggles between two pre-written sites *}

{* Define your two sites here *}
{assign var="siteB_url" value="https://shop103401.mywebshop.io/?store=3&lang=DK3"}
{assign var="siteB_label" value="Next Level Cozy"}
{assign var="siteB_logo" value="assets/images/nlc_fav.png"}
{assign var="siteA_url" value="https://shop103401.mywebshop.io/?store=1&lang=DK1"}
{assign var="siteA_label" value="SharktorBrewing"}
{assign var="siteA_logo" value="assets/images/sh_fav.png"}

{* Configure current host *}
{assign var="currentHost" value="shop103401.mywebshop.io"}

{* Determine which site to show *}
{if $currentHost eq "shop103401.mywebshop.io"}
    {assign var="other_url" value=$siteB_url}
    {assign var="other_label" value=$siteB_label}
    {assign var="other_logo" value=$siteB_logo}
{else}
    {assign var="other_url" value=$siteA_url}
    {assign var="other_label" value=$siteA_label}
    {assign var="other_logo" value=$siteA_logo}
{/if}

<div class="site-switch-dropdown">
  {include file='modules/widgets/logo/logo.tpl'}
  <a href="#" class="site-switch-toggle" aria-haspopup="true" aria-expanded="false">
    <i class="icon-switch"></i>
  </a>
  <ul class="site-switch-menu" role="menu">
    <li role="menuitem">
      <a href="{$other_url}">
        {* Use addLink here to generate correct asset URL *}
        <img src="{$template.cdn}/{locateFile file=$other_logo}" alt="{$other_label} logo" class="site-switch-menu-logo" />
        <span class="site-switch-menu-label">{$other_label}</span>
      </a>
    </li>
  </ul>
</div>