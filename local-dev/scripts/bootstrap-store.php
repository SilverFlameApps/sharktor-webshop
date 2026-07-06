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
update_option('woocommerce_hide_out_of_stock_items', 'no');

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
    $is_variable = !empty($data['variations']);
    $product = null;

    if ($existing) {
        $product = $is_variable ? new WC_Product_Variable($existing) : new WC_Product_Simple($existing);
    } else {
        $product = $is_variable ? new WC_Product_Variable() : new WC_Product_Simple();
    }

    $product->set_name($data['name']);
    $product->set_sku($data['sku']);
    if ($is_variable) {
        $total_stock = array_sum(array_map(static function ($variation) {
            return (int) ($variation['stock'] ?? 0);
        }, $data['variations']));
        $product->set_manage_stock(false);
        $product->set_stock_status($total_stock > 0 ? 'instock' : 'outofstock');
    } else {
        $product->set_regular_price((string) $data['price']);
        $product->set_manage_stock(true);
        $product->set_stock_quantity($data['stock']);
        $product->set_stock_status($data['stock'] > 0 ? 'instock' : 'outofstock');
    }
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
            $term_ids = [];
            foreach ($values as $value) {
                $term_ids[] = sharktor_term($value, $taxonomy);
            }

            $attribute = new WC_Product_Attribute();
            $attribute->set_id(wc_attribute_taxonomy_id_by_name($taxonomy));
            $attribute->set_name($taxonomy);
            $attribute->set_options(array_filter($term_ids));
            $attribute->set_visible(true);
            $attribute->set_variation(!empty($data['variation_attributes']) && in_array($taxonomy, $data['variation_attributes'], true));
            $attributes[] = $attribute;
        }
        $product->set_attributes($attributes);
    }

    $product->save();
    $product_id = $product->get_id();

    if ($is_variable) {
        sharktor_sync_variations($product_id, $data);
        WC_Product_Variable::sync($product_id);
    }

    return $product_id;
}

function sharktor_sync_variations($product_id, $data) {
    $existing_variation_ids = wc_get_products([
        'type' => 'variation',
        'parent' => $product_id,
        'limit' => -1,
        'return' => 'ids',
    ]);
    $wanted_skus = [];

    foreach ($data['variations'] as $variation_data) {
        $variation_sku = $data['sku'] . '-' . strtoupper($variation_data['sku_suffix']);
        $wanted_skus[] = $variation_sku;
        $variation_id = wc_get_product_id_by_sku($variation_sku);
        $variation = $variation_id ? new WC_Product_Variation($variation_id) : new WC_Product_Variation();

        $variation->set_parent_id($product_id);
        $variation->set_sku($variation_sku);
        $variation->set_regular_price((string) ($variation_data['price'] ?? $data['price']));
        $variation->set_manage_stock(true);
        $variation->set_stock_quantity((int) $variation_data['stock']);
        $variation->set_stock_status(((int) $variation_data['stock']) > 0 ? 'instock' : 'outofstock');
        $variation->set_weight((string) ($variation_data['weight'] ?? $data['weight']));
        if (!empty($data['shipping_class_id'])) {
            $variation->set_shipping_class_id($data['shipping_class_id']);
        }

        $attributes = [];
        foreach ($variation_data['attributes'] as $taxonomy => $value) {
            $term_id = sharktor_term($value, $taxonomy);
            $term = $term_id ? get_term($term_id, $taxonomy) : null;
            if ($term && !is_wp_error($term)) {
                $attributes[$taxonomy] = $term->slug;
            }
        }
        $variation->set_attributes($attributes);
        $variation->save();
    }

    foreach ($existing_variation_ids as $variation_id) {
        $variation = wc_get_product($variation_id);
        if ($variation instanceof WC_Product_Variation && !in_array($variation->get_sku(), $wanted_skus, true)) {
            $variation->delete(true);
        }
    }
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
        'variation_attributes' => [$pa_size],
        'variations' => [
            ['sku_suffix' => 'S', 'stock' => 2, 'attributes' => [$pa_size => 'Small']],
            ['sku_suffix' => 'M', 'stock' => 3, 'attributes' => [$pa_size => 'Medium']],
            ['sku_suffix' => 'L', 'stock' => 5, 'attributes' => [$pa_size => 'Large']],
            ['sku_suffix' => 'XL', 'stock' => 0, 'attributes' => [$pa_size => 'XLarge']],
            ['sku_suffix' => 'XXL', 'stock' => 10, 'attributes' => [$pa_size => 'XXLarge']],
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
