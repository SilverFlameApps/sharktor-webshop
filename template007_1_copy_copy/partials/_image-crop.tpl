{* =========================================================================
   Partial: Define a single, global image&#8209;crop mode variable
   This literal ensures crop mode; change to "fill" if desired.
   ========================================================================= *}
{* Global image crop mode *}
{assign var="globalImageCrop" value=$template.settings.SETTINGS_IMAGE_CROP|default:"crop"}

{* Per-store background colour — NLC uses languageIso ending in '3' *}
{if substr($general.languageIso, -1) == '3'}
  {assign var="imageBgColor" value="#2a1f17"}
{else}
  {assign var="imageBgColor" value=$template.settings.DESIGN_IMAGE_BACKGROUND_COLOR_PRODUCTS}
{/if}

{* If fill mode, use the per-store colour as the crop parameter *}
{if $globalImageCrop eq 'fill'}
  {assign var="globalImageCrop" value=$imageBgColor}
{/if}