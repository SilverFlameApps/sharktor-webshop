<?php
if (!defined('ABSPATH')) {
    exit;
}

get_header();

$storefront = Sharktor_Storefront::instance();
if ($storefront) {
    echo $storefront->render_shop_page();
}

get_footer();
