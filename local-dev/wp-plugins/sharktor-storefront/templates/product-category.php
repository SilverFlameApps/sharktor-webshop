<?php
if (!defined('ABSPATH')) {
    exit;
}

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php echo do_blocks('<!-- wp:pattern {"slug":"twentytwentyfive/header"} /-->'); ?>

<?php
$storefront = Sharktor_Storefront::instance();
if ($storefront) {
    echo $storefront->render_product_category_page();
}
?>

<?php echo do_blocks('<!-- wp:pattern {"slug":"twentytwentyfive/footer"} /-->'); ?>

<?php wp_footer(); ?>
</body>
</html>
