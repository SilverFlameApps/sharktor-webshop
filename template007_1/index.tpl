{strip}
{*** Library CSS ***}
{addLink href='assets/css/libs.css'}

{*** Template CSS ***}
{addLink href='assets/css/template.css'}

{*** Theme CSS ***}
{addLink href='assets/css/theme.css'}

{*** Custom CSS ***}
{addLink href='assets/css/custom.css'}

{*** Print CSS ***}
{addLink href='assets/css/print.css' media='print'}

{*** Framework JS ***}
{$bundleVersion = $template.settings.BUNDLE_VERSION}
{if isset($bundleVersion) && $bundleVersion !== "1.0.0"}
    {addScript src="assets/js/{$bundleVersion}/app.js"}
{else}
    {addScript src='assets/js/app.js'}
{/if}

{*** Scripts JS ***}
{addScript src='assets/js/template.js'}

{$columnClass = "col-s-4 col-m-12 col-l-12 col-xl-24"}
{collection assign=boxes controller=moduleBox}
{$boxes = $boxes->groupBy('Position')}

{* Calculate number of columns needed *}
{if !empty($boxes.left) and !empty($boxes.right)}
    {$columnClass = "col-s-4 col-m-12 col-l-6 col-xl-14"}
    {$columns = 2}
{elseif !empty($boxes.left) or !empty($boxes.right)}
    {$columnClass = "col-s-4 col-m-12 col-l-9 col-xl-19"}
    {$columns = 1}
{/if}

{$productFilterAcivated =
    $access.productfilter
    && $settings.shop_product_filter_enabled
}

{$isProductListPage =
    $page.type == 'product'
    && (count($page.paths) == 2 || isset($smarty.get['search']) || isset($smarty.get['brand']) || isset($smarty.get['new']) || isset($smarty.get['sale']))
}

{* Act like filter is a column on product lists *}
{if !$columns && $productFilterAcivated && $isProductListPage}
    {$columns = 1}
{/if}

{* Let the productlist take up the left column width *}
{if $isProductListPage}
    {if !empty($boxes.right)}
        {$columnClass = "col-s-4 col-m-12 col-l-9 col-xl-19"}
    {else}
        {$columnClass = "col-s-4 col-m-12 col-l-12 col-xl-24"}
    {/if}
{/if}

{/strip}<!DOCTYPE html>
<!--[if lt IE 7 ]> <html class="ie6 ielt9 no-js" lang="{$general.languageIso639}"> <![endif]-->
<!--[if IE 7 ]>    <html class="ie7 ielt9 no-js" lang="{$general.languageIso639}"> <![endif]-->
<!--[if IE 8 ]>    <html class="ie8 ielt9 no-js" lang="{$general.languageIso639}"> <![endif]-->
<!--[if IE 9 ]>    <html class="ie9 no-js" lang="{$general.languageIso639}"> <![endif]-->
<!--[if (gt IE 9)|!(IE)]><!--> <html class="no-js" lang="{$general.languageIso639}"> <!--<![endif]-->
<head prefix="og: http://ogp.me/ns#
              fb: http://ogp.me/ns/fb#
              ng: http://angularjs.org">
    {head_include}

   {include file="partials/_image-crop.tpl"}

</head>
    <body id="ng-app" data-ng-app="platform-app" data-ng-strict-di class="type-{$page.name} page{$page.id} {if $page.isFrontPage}frontpage{/if} {if isset($smarty.get.store) && $smarty.get.store == 1}store-sharktor{else}store-nlc{/if} {if $page.isFrontPage}frontpage{/if}" itemscope itemtype="http://schema.org/WebPage">

        <input type="checkbox" id="toggleSidebar" hidden />
        <div id="site-wrapper">

            {* SIDEBAR *}
            {include file="modules/widgets/sidebar/sidebar.tpl"}

            {* OVERLAY *}
            <label for="toggleSidebar" id="site-overlay"></label>

            {* CONTENT *}
            <main id="site-content">

                {* HEADER *}
                {include file='partials/top.tpl'}

                {* USP *}
                {include file="modules/widgets/usp/usp.tpl"}

                {* SLICK *}
                {include file='modules/widgets/slick/slick.tpl'}

                {if !$page.isFrontPage and ($template.settings.SETTINGS_SHOW_BREADCRUMB or $template.settings.SETTINGS_SHOW_PRINT)}
                    <div class="container with-xlarge toolbar">
                        {if $template.settings.SETTINGS_SHOW_BREADCRUMB}
                            {* Breadcrumbs / navigation of the entire site *}
                            {breadcrumbs}
                        {/if}
                    </div>
                {/if}

                <div class="container with-xlarge page-content">
                    <div class="row">

                        {if !empty($boxes.left) && !$isProductListPage}
                            {include file='modules/column/column.tpl' boxes=$boxes.left}
                        {/if}

                        <div class="{$columnClass}">
                            {* Notification *}
                            {include file="modules/widgets/notification/notification.tpl"}

                            {if $page.isFrontPage}

                                {* CATEGORIES 
                                {if $general.isShop}
                                    {include file="modules/widgets/categories/categories.tpl"}
                                {/if}*}

                                <section class="section">
                                    {pageTypeInclude}
                                </section>

                                {* PRODUCTS *}
                                {if $general.isShop}
                                    {collection assign=featured controller=productList focus=frontpage orderBy=Sorting}
                                    {if $featured->getActualSize() gt 0}
                                        <section class="section">
                                            <header class="page-title">
                                                <h3>{$text.PRODUCT_CATALOG_FOCUS_FRONTPAGE_HEADLINE}</h3>
                                            </header>
                                            {include file='modules/product/product-list-combined.tpl' productlist=$featured onlyProducts=true}
                                        </section>
                                    {/if}
                                {/if}
                            {else}
                                {pageTypeInclude}
                            {/if}

                        </div>

                        {if !empty($boxes.right)}
                            {include file='modules/column/column.tpl' boxes=$boxes.right}
                        {/if}
                    </div>
                </div>

                {* FOOTER *}
                {include file='partials/bottom.tpl'}
            </main>
        </div>

        {* General overlays *}
        {if $shop and $shop.priceTerms}
            {include file='modules/widgets/overlay/overlay.tpl' dataId='priceTerms' dataItemId=$shop.priceTerms.id}
        {/if}

        {* Cookie consent *}
        {include file="modules/widgets/cookie/cookie.tpl"}

        {body_include}

{literal}
<script>
document.addEventListener('DOMContentLoaded', function(){
  // 1) Fetch your settings JSON
  var settingsPath = 'https://sharktorbrewing.com/upload_dir/templates/template007_1/source/settings/settings_values.json';

  // If we’re on the basket page, do nothing
  if (window.location.pathname.indexOf('/basket/') === 0) {
    return;
  }

  fetch(settingsPath)
    .then(function(res){
      if (!res.ok) throw new Error('HTTP '+res.status);
      return res.json();
    })
    .then(function(cfg){
      // 2) Get the allowed list of Categories from Settings JSON
      var allowed = cfg.SETTINGS_VISIBLE_CATEGORY_IDS || [];

      function hideDisallowed() {
        document.querySelectorAll('[data-category-id]').forEach(function(el){
          var cat = parseInt(el.getAttribute('data-category-id'),10);
          el.style.display = allowed.indexOf(cat) === -1 ? 'none' : '';
        });
      }

// 2) Poll until Angular spits out at least one product-item
      var poll = setInterval(function(){
        // look for your repeated element
        var first = document.querySelector('[data-ng-repeat="product in productlist track by product.Id"]');
        if (!first) return;       // not ready yet
        clearInterval(poll);

        // first pass
        hideDisallowed();

        // 3) now watch its parent for any future injections
        var container = first.parentNode;
        if (container) {
          new MutationObserver(hideDisallowed)
            .observe(container, {childList: true, subtree: true});
        }
      }, 100);
    })
    .catch(console.error);
});
</script>
{/literal}

    </body>
    <div class="js-debug" data-crop-mode="{$globalImageCrop}"></div>
</html>
