<?php
if (!defined('ABSPATH')) {
    fwrite(STDERR, "This script must run through WP-CLI.\n");
    exit(1);
}

if (!class_exists('WooCommerce')) {
    fwrite(STDERR, "WooCommerce is not active.\n");
    exit(1);
}

update_option('woocommerce_default_country', 'DK');
update_option('woocommerce_currency', 'DKK');
update_option('woocommerce_currency_pos', 'right_space');
update_option('woocommerce_price_decimal_sep', ',');
update_option('woocommerce_price_thousand_sep', '.');
update_option('woocommerce_price_num_decimals', '2');
update_option('woocommerce_calc_taxes', 'yes');
update_option('woocommerce_prices_include_tax', 'yes');
update_option('woocommerce_tax_display_shop', 'incl');
update_option('woocommerce_tax_display_cart', 'incl');
update_option('woocommerce_enable_guest_checkout', 'yes');
update_option('woocommerce_enable_checkout_login_reminder', 'no');
update_option('woocommerce_manage_stock', 'yes');

function sharktor_term($name, $taxonomy, $args = []) {
    $term = term_exists($name, $taxonomy);
    if (!$term) {
        $term = wp_insert_term($name, $taxonomy, $args);
    }

    if (is_wp_error($term)) {
        WP_CLI::warning($term->get_error_message());
        return null;
    }

    return (int) (is_array($term) ? $term['term_id'] : $term);
}

function sharktor_attribute($label, $slug) {
    global $wpdb;

    $taxonomy = 'pa_' . $slug;
    $exists = $wpdb->get_var($wpdb->prepare(
        "SELECT attribute_id FROM {$wpdb->prefix}woocommerce_attribute_taxonomies WHERE attribute_name = %s",
        $slug
    ));

    if (!$exists) {
        wc_create_attribute([
            'name' => $label,
            'slug' => $slug,
            'type' => 'select',
            'order_by' => 'menu_order',
            'has_archives' => true,
        ]);
        delete_transient('wc_attribute_taxonomies');
    }

    if (!taxonomy_exists($taxonomy)) {
        register_taxonomy($taxonomy, ['product'], [
            'hierarchical' => false,
            'label' => $label,
            'query_var' => true,
            'rewrite' => ['slug' => $taxonomy],
        ]);
    }

    return $taxonomy;
}

function sharktor_product($data) {
    $existing = wc_get_product_id_by_sku($data['sku']);
    $product = $existing ? wc_get_product($existing) : new WC_Product_Simple();

    $product->set_name($data['name']);
    $product->set_sku($data['sku']);
    $product->set_regular_price((string) $data['price']);
    $product->set_manage_stock(true);
    $product->set_stock_quantity($data['stock']);
    $product->set_stock_status($data['stock'] > 0 ? 'instock' : 'outofstock');
    $product->set_featured(!empty($data['featured']));
    $product->set_weight((string) $data['weight']);
    if (!empty($data['shipping_class_id'])) {
        $product->set_shipping_class_id($data['shipping_class_id']);
    }
    if (array_key_exists('abv_text', $data)) {
        $product->update_meta_data('_sharktor_abv_text', $data['abv_text']);
    }
    $product->set_short_description($data['short']);
    $product->set_description($data['description']);
    $product->set_category_ids($data['categories']);

    $product->update_meta_data('_sharktor_featured_home', !empty($data['feature_home']) ? 'yes' : 'no');
    $product->update_meta_data('_sharktor_featured_sharktor', !empty($data['feature_sharktor']) ? 'yes' : 'no');
    $product->update_meta_data('_sharktor_featured_nlc', !empty($data['feature_nlc']) ? 'yes' : 'no');

    if (!empty($data['attributes'])) {
        $attributes = [];
        foreach ($data['attributes'] as $taxonomy => $values) {
            foreach ($values as $value) {
                sharktor_term($value, $taxonomy);
            }

            $attribute = new WC_Product_Attribute();
            $attribute->set_name($taxonomy);
            $attribute->set_options($values);
            $attribute->set_visible(true);
            $attribute->set_variation(false);
            $attributes[] = $attribute;
        }
        $product->set_attributes($attributes);
    }

    $product->save();
    return $product->get_id();
}

$brand_sharktor = sharktor_term('Sharktor Brewing', 'product_cat', ['slug' => 'sharktor-brewing']);
$brand_nlc = sharktor_term('Next Level Cozy', 'product_cat', ['slug' => 'next-level-cozy']);
$beer = sharktor_term('Beers & More', 'product_cat', ['slug' => 'beers-more', 'parent' => $brand_sharktor]);
$packs = sharktor_term('Beer Packs', 'product_cat', ['slug' => 'beer-packs', 'parent' => $brand_sharktor]);
$sauce = sharktor_term('Hot Sauces', 'product_cat', ['slug' => 'hot-sauces', 'parent' => $brand_sharktor]);
$shirts = sharktor_term('T-Shirts', 'product_cat', ['slug' => 't-shirts', 'parent' => $brand_nlc]);
$socks = sharktor_term('Socks', 'product_cat', ['slug' => 'socks', 'parent' => $brand_nlc]);

$shipping_beer = sharktor_term('Beer and glass', 'product_shipping_class', ['slug' => 'beer-and-glass']);
$shipping_clothing = sharktor_term('Clothing', 'product_shipping_class', ['slug' => 'clothing']);
$shipping_sauce = sharktor_term('Sauce and merch', 'product_shipping_class', ['slug' => 'sauce-and-merch']);

$pa_brand = sharktor_attribute('Brand', 'brand');
$pa_style = sharktor_attribute('Style', 'style');
$pa_abv = sharktor_attribute('ABV', 'abv');
$pa_can_size = sharktor_attribute('Can size', 'can-size');
$pa_ingredients = sharktor_attribute('Ingredients', 'ingredients');
$pa_size = sharktor_attribute('Size', 'size');
$pa_color = sharktor_attribute('Color', 'color');

$products = [
    [
        'sku' => 'SH-DEMO-IPA',
        'name' => 'Sharktor Demo IPA',
        'price' => '45',
        'stock' => 48,
        'weight' => '0.48',
        'featured' => true,
        'feature_home' => true,
        'feature_sharktor' => true,
        'abv_text' => '6.2%',
        'shipping_class_id' => $shipping_beer,
        'short' => 'Prototype beer product with style, ABV, can size, stock, weight, and ingredients.',
        'description' => 'Local prototype product used to test WooCommerce beer fields, stock handling, and mixed-cart checkout.<br><br><strong>Ingredients:</strong> Water, <strong>barley</strong>, <strong>oats</strong>, hops, yeast.',
        'categories' => [$brand_sharktor, $beer],
        'attributes' => [
            $pa_brand => ['Sharktor Brewing'],
            $pa_style => ['IPA'],
            $pa_abv => ['6.2%'],
            $pa_can_size => ['44cl'],
            $pa_ingredients => ['Water, barley, oats, hops, yeast'],
        ],
    ],
    [
        'sku' => 'SH-DEMO-PACK',
        'name' => 'Sharktor Mixed Beer Pack',
        'price' => '249',
        'stock' => 18,
        'weight' => '2.90',
        'featured' => true,
        'feature_home' => true,
        'feature_sharktor' => true,
        'shipping_class_id' => $shipping_beer,
        'short' => 'Demo bundle for testing packs, shipping assumptions, and cart messaging.',
        'description' => 'A local-only beer pack placeholder for the migration prototype.<br><br><strong>Ingredients:</strong> See individual cans. Contains <strong>barley</strong>.',
        'categories' => [$brand_sharktor, $packs],
        'attributes' => [
            $pa_brand => ['Sharktor Brewing'],
            $pa_can_size => ['33cl', '44cl'],
            $pa_ingredients => ['Mixed beer pack, see individual cans'],
        ],
    ],
    [
        'sku' => 'SH-DEMO-HOT',
        'name' => 'Sharktor Hot Sauce',
        'price' => '79',
        'stock' => 30,
        'weight' => '0.35',
        'featured' => false,
        'feature_sharktor' => true,
        'shipping_class_id' => $shipping_sauce,
        'short' => 'Demo hot sauce product for non-alcohol product browsing.',
        'description' => 'Placeholder product for testing non-beer Sharktor categories.<br><br><strong>Ingredients:</strong> Chili, vinegar, salt, spices.',
        'categories' => [$brand_sharktor, $sauce],
        'attributes' => [
            $pa_brand => ['Sharktor Brewing'],
            $pa_ingredients => ['Chili, vinegar, salt, spices'],
        ],
    ],
    [
        'sku' => 'NLC-DEMO-TEE',
        'name' => 'Next Level Cozy Tee',
        'price' => '199',
        'stock' => 24,
        'weight' => '0.25',
        'featured' => true,
        'feature_home' => true,
        'feature_nlc' => true,
        'shipping_class_id' => $shipping_clothing,
        'short' => 'Demo clothing product for the NLC storefront.',
        'description' => 'Placeholder product for testing clothing fields and shared checkout with beer.',
        'categories' => [$brand_nlc, $shirts],
        'attributes' => [
            $pa_brand => ['Next Level Cozy'],
            $pa_size => ['Small', 'Medium', 'Large', 'XLarge', 'XXLarge'],
            $pa_color => ['Black'],
        ],
    ],
    [
        'sku' => 'NLC-DEMO-SOCKS',
        'name' => 'Next Level Cozy Socks',
        'price' => '89',
        'stock' => 40,
        'weight' => '0.12',
        'featured' => true,
        'feature_home' => true,
        'feature_nlc' => true,
        'shipping_class_id' => $shipping_clothing,
        'short' => 'Demo socks product for testing mixed carts with beer.',
        'description' => 'Placeholder product for the shared Sharktor/NLC cart prototype.',
        'categories' => [$brand_nlc, $socks],
        'attributes' => [
            $pa_brand => ['Next Level Cozy'],
            $pa_size => ['One size'],
            $pa_color => ['Warm grey'],
        ],
    ],
];

foreach ($products as $product) {
    $id = sharktor_product($product);
    WP_CLI::log("Product ready: {$product['sku']} (#{$id})");
}

$home_content = '<!-- wp:shortcode -->[sharktor_storefront brand="home"]<!-- /wp:shortcode -->';
$sharktor_content = '<!-- wp:shortcode -->[sharktor_storefront brand="sharktor"]<!-- /wp:shortcode -->';
$nlc_content = '<!-- wp:shortcode -->[sharktor_storefront brand="next-level-cozy"]<!-- /wp:shortcode -->';

$pages = [
    'Home' => [
        'slug' => 'homepage',
        'content' => $home_content,
        'front_page' => true,
    ],
    'Sharktor Brewing' => [
        'slug' => 'sharktor-brewing',
        'content' => $sharktor_content,
    ],
    'Next Level Cozy' => [
        'slug' => 'next-level-cozy',
        'content' => $nlc_content,
    ],
];

foreach ($pages as $title => $page) {
    $existing = get_page_by_path($page['slug']);
    $postarr = [
        'post_title' => $title,
        'post_name' => $page['slug'],
        'post_content' => $page['content'],
        'post_status' => 'publish',
        'post_type' => 'page',
    ];

    if ($existing) {
        $postarr['ID'] = $existing->ID;
        wp_update_post($postarr);
        WP_CLI::log("Page updated: {$title}");
    } else {
        $existing = get_post(wp_insert_post($postarr));
        WP_CLI::log("Page created: {$title}");
    }

    if (!empty($page['front_page']) && $existing) {
        update_option('show_on_front', 'page');
        update_option('page_on_front', $existing->ID);
        WP_CLI::log("Static front page set: {$title}");
    }
}

flush_rewrite_rules();
WP_CLI::success('Local Sharktor/NLC WooCommerce prototype data is ready.');
