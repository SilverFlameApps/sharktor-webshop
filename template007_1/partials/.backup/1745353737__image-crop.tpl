{* =========================================================================
   Partial: Define a single, global image&#8209;crop mode variable
   This literal ensures crop mode; change to "fill" if desired.
   ========================================================================= *}
{assign var="globalImageCrop" value=$template.settings.SETTINGS_IMAGE_CROP|default:"crop"}