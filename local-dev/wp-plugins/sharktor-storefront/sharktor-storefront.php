<?php
/**
 * Plugin Name: Sharktor Storefront
 * Description: Local storefront pages and product highlight controls for Sharktor Brewing and Next Level Cozy.
 * Version: 0.3.3
 * Author: Sharktor Local Prototype
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Sharktor_Storefront {
    private const VERSION = '0.3.3';
    private const CURRENCY_COOKIE = 'sharktor_currency';
    private const BASE_CURRENCY = 'DKK';
    private const ALT_CURRENCY = 'EUR';
    private const FALLBACK_DKK_PER_EUR = 7.46;
    private const RATE_OPTION = 'sharktor_dkk_per_eur';
    private const RATE_UPDATED_OPTION = 'sharktor_dkk_per_eur_updated';
    private const RATE_SOURCE_URL = 'https://www.nationalbanken.dk/api/currencyrates?format=rss&isocodes=eur&lang=da';
    private const RATE_CRON_HOOK = 'sharktor_storefront_update_currency_rate';

    private const META_ABV = '_sharktor_abv_text';
    private const META_HOME = '_sharktor_featured_home';
    private const META_SHARKTOR = '_sharktor_featured_sharktor';
    private const META_NLC = '_sharktor_featured_nlc';

    private static $instance = null;
    private $script_settings_added = false;

    public function __construct() {
        self::$instance = $this;

        add_shortcode('sharktor_storefront', [$this, 'render_shortcode']);
        add_action('init', [$this, 'ensure_local_store_visible'], 5);
        add_action('init', [$this, 'handle_currency_switch']);
        add_action('init', [$this, 'ensure_currency_rate_schedule'], 20);
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
        add_action('wp_footer', [$this, 'render_currency_switcher']);
        add_action(self::RATE_CRON_HOOK, [$this, 'update_currency_rate']);
        add_filter('body_class', [$this, 'body_class']);
        add_filter('woocommerce_variation_option_name', [$this, 'variation_option_name'], 10, 4);
        add_filter('woocommerce_dropdown_variation_attribute_options_html', [$this, 'variation_dropdown_html'], 10, 2);
        add_action('woocommerce_product_options_general_product_data', [$this, 'render_product_fields']);
        add_action('woocommerce_admin_process_product_object', [$this, 'save_product_fields']);
        add_action('wp_ajax_sharktor_storefront_set_cart_quantity', [$this, 'set_cart_quantity']);
        add_action('wp_ajax_nopriv_sharktor_storefront_set_cart_quantity', [$this, 'set_cart_quantity']);
        add_filter('render_block_woocommerce/product-collection', [$this, 'render_shop_collection'], 20, 2);
        add_filter('template_include', [$this, 'shop_template'], 50);
        add_filter('woocommerce_currency', [$this, 'woocommerce_currency']);
        add_filter('woocommerce_currency_symbol', [$this, 'woocommerce_currency_symbol'], 10, 2);
        add_filter('woocommerce_product_get_price', [$this, 'convert_price'], 20, 2);
        add_filter('woocommerce_product_get_regular_price', [$this, 'convert_price'], 20, 2);
        add_filter('woocommerce_product_get_sale_price', [$this, 'convert_price'], 20, 2);
        add_filter('woocommerce_product_variation_get_price', [$this, 'convert_price'], 20, 2);
        add_filter('woocommerce_product_variation_get_regular_price', [$this, 'convert_price'], 20, 2);
        add_filter('woocommerce_product_variation_get_sale_price', [$this, 'convert_price'], 20, 2);
        add_filter('woocommerce_variation_prices_price', [$this, 'convert_variation_price'], 20, 3);
        add_filter('woocommerce_variation_prices_regular_price', [$this, 'convert_variation_price'], 20, 3);
        add_filter('woocommerce_variation_prices_sale_price', [$this, 'convert_variation_price'], 20, 3);
        add_filter('woocommerce_get_variation_prices_hash', [$this, 'variation_prices_hash'], 20, 3);
        add_filter('woocommerce_package_rates', [$this, 'convert_shipping_rates'], 20);
    }

    public static function instance() {
        return self::$instance;
    }

    private function selected_currency() {
        if ($this->is_admin_price_context()) {
            return self::BASE_CURRENCY;
        }

        $currency = '';

        if (function_exists('WC') && WC()->session) {
            $currency = (string) WC()->session->get(self::CURRENCY_COOKIE);
        }

        if ($currency === '' && isset($_COOKIE[self::CURRENCY_COOKIE])) {
            $currency = strtoupper(sanitize_key(wp_unslash($_COOKIE[self::CURRENCY_COOKIE])));
        }

        return $currency === self::ALT_CURRENCY ? self::ALT_CURRENCY : self::BASE_CURRENCY;
    }

    private function is_admin_price_context() {
        return is_admin() && !wp_doing_ajax();
    }

    private function convert_raw_amount($amount) {
        if ($amount === '' || !is_numeric($amount)) {
            return $amount;
        }

        return wc_format_decimal(((float) $amount) / $this->dkk_per_eur(), wc_get_price_decimals());
    }

    private function dkk_per_eur() {
        $rate = (float) get_option(self::RATE_OPTION, 0);
        return $rate > 0 ? $rate : self::FALLBACK_DKK_PER_EUR;
    }

    public static function activate() {
        if (!wp_next_scheduled(self::RATE_CRON_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::RATE_CRON_HOOK);
        }

        $instance = self::instance();
        if ($instance) {
            $instance->update_currency_rate();
        }
    }

    public static function deactivate() {
        wp_clear_scheduled_hook(self::RATE_CRON_HOOK);
    }

    public function ensure_local_store_visible() {
        if (function_exists('wp_get_environment_type') && wp_get_environment_type() === 'local' && get_option('woocommerce_coming_soon') === 'yes') {
            update_option('woocommerce_coming_soon', 'no');
        }
    }

    public function body_class($classes) {
        if (is_singular()) {
            $post = get_post();
            if ($post && has_shortcode($post->post_content, 'sharktor_storefront')) {
                $classes[] = 'sharktor-storefront-page';
            }
        }

        return $classes;
    }

    public function register_assets() {
        wp_register_style(
            'sharktor-storefront',
            plugins_url('assets/storefront.css', __FILE__),
            [],
            self::VERSION
        );

        wp_register_script(
            'sharktor-storefront',
            plugins_url('assets/storefront.js', __FILE__),
            [],
            self::VERSION,
            true
        );

        if (!is_admin()) {
            wp_enqueue_style('sharktor-storefront');
            wp_enqueue_script('sharktor-storefront');
        }
    }

    private function enqueue_storefront_assets() {
        wp_enqueue_style('sharktor-storefront');
        wp_enqueue_script('sharktor-storefront');

        if ($this->script_settings_added) {
            return;
        }

        wp_add_inline_script(
            'sharktor-storefront',
            'window.sharktorStorefront = ' . wp_json_encode([
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('sharktor_storefront_cart'),
            ]) . ';',
            'before'
        );

        $this->script_settings_added = true;
    }

    public function handle_currency_switch() {
        if (empty($_GET['sharktor_currency'])) {
            return;
        }

        $currency = strtoupper(sanitize_key(wp_unslash($_GET['sharktor_currency'])));
        if (!in_array($currency, [self::BASE_CURRENCY, self::ALT_CURRENCY], true)) {
            return;
        }

        setcookie(self::CURRENCY_COOKIE, $currency, time() + MONTH_IN_SECONDS, COOKIEPATH ?: '/', COOKIE_DOMAIN, is_ssl(), true);
        $_COOKIE[self::CURRENCY_COOKIE] = $currency;

        if (function_exists('WC') && WC()->session) {
            WC()->session->set(self::CURRENCY_COOKIE, $currency);
        }

        if (function_exists('WC') && WC()->cart) {
            WC()->cart->calculate_totals();
        }

        wp_safe_redirect(remove_query_arg('sharktor_currency'));
        exit;
    }

    public function ensure_currency_rate_schedule() {
        if (!wp_next_scheduled(self::RATE_CRON_HOOK)) {
            wp_schedule_event(time() + HOUR_IN_SECONDS, 'daily', self::RATE_CRON_HOOK);
        }
    }

    public function woocommerce_currency($currency) {
        return $this->selected_currency();
    }

    public function woocommerce_currency_symbol($symbol, $currency) {
        if ($this->selected_currency() === self::ALT_CURRENCY) {
            return html_entity_decode('&euro;', ENT_QUOTES, 'UTF-8');
        }

        return $symbol;
    }

    public function convert_price($price, $product = null) {
        if ($this->selected_currency() !== self::ALT_CURRENCY || $this->is_admin_price_context()) {
            return $price;
        }

        if ($price === '' || !is_numeric($price)) {
            return $price;
        }

        return wc_format_decimal(((float) $price) / $this->dkk_per_eur(), wc_get_price_decimals());
    }

    public function convert_variation_price($price, $variation = null, $product = null) {
        return $this->convert_price($price, $variation);
    }

    public function variation_prices_hash($hash, $product, $for_display) {
        $hash['sharktor_currency'] = $this->selected_currency();
        if ($this->selected_currency() === self::ALT_CURRENCY) {
            $hash['sharktor_dkk_per_eur'] = $this->dkk_per_eur();
        }

        return $hash;
    }

    public function update_currency_rate() {
        $response = wp_remote_get(self::RATE_SOURCE_URL, [
            'timeout' => 12,
            'redirection' => 3,
            'user-agent' => 'Sharktor Storefront currency updater',
        ]);

        if (is_wp_error($response)) {
            return false;
        }

        $body = wp_remote_retrieve_body($response);
        if (!is_string($body) || $body === '') {
            return false;
        }

        $rate = $this->parse_nationalbanken_eur_rate($body);
        if (!$rate) {
            return false;
        }

        update_option(self::RATE_OPTION, $rate, false);
        update_option(self::RATE_UPDATED_OPTION, time(), false);

        return true;
    }

    private function parse_nationalbanken_eur_rate($xml) {
        $previous = libxml_use_internal_errors(true);
        $document = simplexml_load_string($xml);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$document) {
            return 0;
        }

        $items = $document->xpath('//item');
        if (!$items) {
            return 0;
        }

        $latest_rate = 0;

        foreach ($items as $item) {
            $text = wp_strip_all_tags((string) $item->description . ' ' . (string) $item->title);
            if (stripos($text, 'EUR') === false) {
                continue;
            }

            if (preg_match('/(\d+[,.]\d+)/', $text, $match)) {
                $rate_for_100 = (float) str_replace(',', '.', $match[1]);
                if ($rate_for_100 > 100) {
                    $latest_rate = round($rate_for_100 / 100, 6);
                }
            }
        }

        return $latest_rate;
    }

    public function convert_shipping_rates($rates) {
        if ($this->selected_currency() !== self::ALT_CURRENCY || $this->is_admin_price_context()) {
            return $rates;
        }

        $cart_total_dkk = $this->shipping_threshold_cart_total_dkk();

        foreach ($rates as $rate) {
            if ($this->rate_should_be_free_for_base_total($rate, $cart_total_dkk)) {
                $rate->cost = 0;
                $rate->set_taxes(array_map(function () {
                    return 0;
                }, $rate->get_taxes()));

                if (stripos($rate->get_label(), 'free') === false) {
                    $rate->set_label($rate->get_label() . ' (free)');
                }
            }

            $rate->cost = $this->convert_raw_amount($rate->cost);
            $taxes = $rate->get_taxes();
            foreach ($taxes as $key => $tax) {
                $taxes[$key] = $this->convert_raw_amount($tax);
            }
            $rate->set_taxes($taxes);
        }

        return $rates;
    }

    private function shipping_threshold_cart_total_dkk() {
        if (!function_exists('WC') || !WC()->cart) {
            return 0;
        }

        $cart = WC()->cart;
        $total = (float) $cart->cart_contents_total;

        if (wc_tax_enabled()) {
            $total += array_sum((array) $cart->get_cart_contents_taxes());
        }

        return $total * $this->dkk_per_eur();
    }

    private function rate_should_be_free_for_base_total($rate, $cart_total_dkk) {
        if (!is_object($rate) || !method_exists($rate, 'get_method_id') || $cart_total_dkk <= 0) {
            return false;
        }

        $method_id = $rate->get_method_id();
        if ($method_id !== 'shipmondo') {
            return false;
        }

        $settings = get_option(sprintf('woocommerce_%s_%d_settings', $method_id, $rate->get_instance_id()), []);
        if (!is_array($settings) || ($settings['enable_free_shipping'] ?? '') !== 'Yes') {
            return false;
        }

        $threshold = isset($settings['free_shipping_total']) ? (float) $settings['free_shipping_total'] : 0;
        return $threshold > 0 && $cart_total_dkk >= $threshold;
    }

    public function render_currency_switcher() {
        if (is_admin()) {
            return;
        }

        $selected = $this->selected_currency();
        $base_url = remove_query_arg('sharktor_currency');
        ?>
        <nav class="sharktor-currency-switcher is-pending" aria-label="Currency">
            <?php foreach ([self::BASE_CURRENCY, self::ALT_CURRENCY] as $currency) : ?>
                <a class="<?php echo esc_attr($selected === $currency ? 'is-active' : ''); ?>" href="<?php echo esc_url(add_query_arg('sharktor_currency', $currency, $base_url)); ?>" aria-label="<?php echo esc_attr(sprintf('Switch to %s', $currency)); ?>" title="<?php echo esc_attr($this->currency_switcher_title($currency)); ?>">
                    <?php echo $currency === self::ALT_CURRENCY ? '&euro;' : esc_html('kr.'); ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <a class="sharktor-cart-icon-link is-pending" href="<?php echo esc_url(wc_get_cart_url()); ?>" aria-label="<?php esc_attr_e('View cart', 'sharktor-storefront'); ?>">
            <span class="sharktor-cart-icon-link__glyph" aria-hidden="true">
                <svg viewBox="0 0 24 24" focusable="false">
                    <path d="M6.2 6h15.1l-1.7 8.4a2 2 0 0 1-2 1.6H8.4a2 2 0 0 1-2-1.7L5 3H2.8"></path>
                    <circle cx="9" cy="20" r="1.4"></circle>
                    <circle cx="18" cy="20" r="1.4"></circle>
                </svg>
            </span>
            <span class="sharktor-cart-icon-link__count" data-cart-count><?php echo esc_html(function_exists('WC') && WC()->cart ? WC()->cart->get_cart_contents_count() : 0); ?></span>
        </a>
        <?php
    }

    private function currency_switcher_title($currency) {
        if ($currency === self::ALT_CURRENCY) {
            $updated = (int) get_option(self::RATE_UPDATED_OPTION, 0);
            $suffix = $updated ? ' Updated ' . wp_date('Y-m-d H:i', $updated) . '.' : '';
            return sprintf('Switch to EUR. Rate: 1 EUR = %.4f DKK.%s', $this->dkk_per_eur(), $suffix);
        }

        return 'Switch to DKK.';
    }

    public function render_product_fields() {
        echo '<div class="options_group">';
        woocommerce_wp_text_input([
            'id' => self::META_ABV,
            'label' => __('ABV', 'sharktor-storefront'),
            'description' => __('Free text value shown on beer cards and 3D can data, for example 6.2%.', 'sharktor-storefront'),
            'desc_tip' => true,
            'placeholder' => '6.2%',
        ]);
        woocommerce_wp_checkbox([
            'id' => self::META_HOME,
            'label' => __('Feature on shared homepage', 'sharktor-storefront'),
            'description' => __('Show this product in the main Sharktor/NLC highlight section.', 'sharktor-storefront'),
        ]);
        woocommerce_wp_checkbox([
            'id' => self::META_SHARKTOR,
            'label' => __('Feature on Sharktor Brewing', 'sharktor-storefront'),
            'description' => __('Show this product on the Sharktor Brewing storefront.', 'sharktor-storefront'),
        ]);
        woocommerce_wp_checkbox([
            'id' => self::META_NLC,
            'label' => __('Feature on Next Level Cozy', 'sharktor-storefront'),
            'description' => __('Show this product on the Next Level Cozy storefront.', 'sharktor-storefront'),
        ]);
        echo '</div>';
    }

    public function save_product_fields($product) {
        if (isset($_POST[self::META_ABV])) {
            $product->update_meta_data(self::META_ABV, wc_clean(wp_unslash($_POST[self::META_ABV])));
        }

        foreach ([self::META_HOME, self::META_SHARKTOR, self::META_NLC] as $key) {
            $product->update_meta_data($key, isset($_POST[$key]) ? 'yes' : 'no');
        }
    }

    public function variation_option_name($name, $term = null, $attribute = '', $product = null) {
        if (!$product instanceof WC_Product_Variable || !$this->is_size_attribute($attribute) || !$term || empty($term->slug)) {
            return $name;
        }

        return $this->size_stock_label($product, $term, $name);
    }

    public function variation_dropdown_html($html, $args) {
        $product = $args['product'] ?? null;
        $attribute = $args['attribute'] ?? '';

        if (!$product instanceof WC_Product_Variable || !$this->is_size_attribute($attribute)) {
            return $html;
        }

        foreach ((array) ($args['options'] ?? []) as $option) {
            $term = get_term_by('slug', $option, 'pa_size');
            if (!$term || is_wp_error($term)) {
                continue;
            }

            $label = $this->size_stock_label($product, $term, $term->name);
            $html = str_replace(
                '>' . esc_html($term->name) . '</option>',
                '>' . esc_html($label) . '</option>',
                $html
            );
        }

        return $html;
    }

    private function size_stock_label(WC_Product_Variable $product, $term, $name) {
        foreach ($product->get_children() as $variation_id) {
            $variation = wc_get_product($variation_id);
            if (!$variation instanceof WC_Product_Variation) {
                continue;
            }

            $variation_attributes = $variation->get_attributes();
            if (($variation_attributes['pa_size'] ?? '') !== $term->slug) {
                continue;
            }

            if (!$variation->is_in_stock()) {
                return sprintf('%s (sold out)', $name);
            }

            $stock = $variation->get_stock_quantity();
            if ($stock !== null) {
                return sprintf('%s (%d left)', $name, (int) $stock);
            }
        }

        return $name;
    }

    private function is_size_attribute($attribute) {
        return in_array($attribute, ['pa_size', 'attribute_pa_size'], true);
    }

    public function render_shortcode($atts) {
        if (!class_exists('WooCommerce')) {
            return '';
        }

        $this->enqueue_storefront_assets();

        $atts = shortcode_atts([
            'brand' => 'home',
        ], $atts, 'sharktor_storefront');

        $brand = sanitize_key($atts['brand']);

        if ($brand === 'next-level-cozy' || $brand === 'nlc') {
            return $this->render_brand_page('nlc');
        }

        if ($brand === 'sharktor' || $brand === 'sharktor-brewing') {
            return $this->render_brand_page('sharktor');
        }

        return $this->render_home_page();
    }

    public function render_shop_collection($block_content, $block) {
        if (!function_exists('is_shop') || !is_shop()) {
            return $block_content;
        }

        $this->enqueue_storefront_assets();

        return $this->render_shop_page();
    }

    public function render_shop_page() {
        $this->enqueue_storefront_assets();

        $filters = $this->shop_filters();
        $products = $this->get_shop_products($filters);

        ob_start();
        ?>
        <main class="sharktor-front sharktor-shop">
            <section class="sharktor-shop__head">
                <p class="sharktor-kicker">Shared basket</p>
                <h1>Shop</h1>
                <p>Beer, packs, hot sauce, clothing, and merch with one cart.</p>
            </section>

            <form class="sharktor-shop-filter" method="get" action="<?php echo esc_url(wc_get_page_permalink('shop')); ?>" data-sharktor-auto-filter>
                <fieldset class="sharktor-shop-filter__group sharktor-shop-filter__group--brand">
                    <legend>Storefront</legend>
                    <?php foreach ($this->brand_filter_options() as $value => $label) : ?>
                        <label class="<?php echo esc_attr($filters['brand'] === $value ? 'is-active' : ''); ?>">
                            <input type="radio" name="brand" value="<?php echo esc_attr($value); ?>" <?php checked($filters['brand'], $value); ?>>
                            <span><?php echo esc_html($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="sharktor-shop-filter__group">
                    <legend>Beer style</legend>
                    <label class="<?php echo esc_attr($filters['style'] === '' ? 'is-active' : ''); ?>">
                        <input type="radio" name="style" value="" <?php checked($filters['style'], ''); ?>>
                        <span>All styles</span>
                    </label>
                    <?php foreach ($this->beer_style_filter_options() as $slug => $label) : ?>
                        <label class="<?php echo esc_attr($filters['style'] === $slug ? 'is-active' : ''); ?>">
                            <input type="radio" name="style" value="<?php echo esc_attr($slug); ?>" <?php checked($filters['style'], $slug); ?>>
                            <span><?php echo esc_html($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </fieldset>

                <fieldset class="sharktor-shop-filter__group sharktor-shop-filter__group--abv">
                    <legend>ABV</legend>
                    <label class="<?php echo esc_attr($filters['abv'] === '' ? 'is-active' : ''); ?>">
                        <input type="radio" name="abv" value="" <?php checked($filters['abv'], ''); ?>>
                        <span>Any ABV</span>
                    </label>
                    <label class="<?php echo esc_attr($filters['abv'] === 'below6' ? 'is-active' : ''); ?>">
                        <input type="radio" name="abv" value="below6" <?php checked($filters['abv'], 'below6'); ?>>
                        <span>Below 6%</span>
                    </label>
                    <label class="<?php echo esc_attr($filters['abv'] === 'above6' ? 'is-active' : ''); ?>">
                        <input type="radio" name="abv" value="above6" <?php checked($filters['abv'], 'above6'); ?>>
                        <span>Above 6%</span>
                    </label>
                </fieldset>

                <a class="sharktor-shop-filter__reset" href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>">Reset</a>
            </form>

            <section class="sharktor-products sharktor-shop__products">
                <div class="sharktor-section-head">
                    <p class="sharktor-kicker">Products</p>
                    <h2><?php echo esc_html($this->shop_results_title($filters, count($products))); ?></h2>
                    <p><?php echo esc_html($this->shop_results_intro($filters)); ?></p>
                </div>
                <div class="sharktor-product-grid">
                    <?php
                    if ($products) {
                        foreach ($products as $product) {
                            echo $this->product_card($product);
                        }
                    } else {
                        echo '<p class="sharktor-empty">No products matched those filters.</p>';
                    }
                    ?>
                </div>
            </section>
        </main>
        <?php
        return ob_get_clean();
    }

    public function shop_template($template) {
        if (function_exists('is_shop') && is_shop()) {
            $shop_template = __DIR__ . '/templates/shop.php';
            if (file_exists($shop_template)) {
                return $shop_template;
            }
        }

        if (function_exists('is_product_category') && is_product_category()) {
            $category_template = __DIR__ . '/templates/product-category.php';
            if (file_exists($category_template)) {
                return $category_template;
            }
        }

        return $template;
    }

    public function render_product_category_page() {
        $term = get_queried_object();
        if (!$term instanceof WP_Term || $term->taxonomy !== 'product_cat') {
            return '';
        }

        $products = $this->get_products('', [$term->slug], 48);
        $description = term_description($term, 'product_cat');

        $this->enqueue_storefront_assets();

        ob_start();
        ?>
        <main class="sharktor-front sharktor-shop sharktor-category">
            <?php if (function_exists('woocommerce_breadcrumb')) : ?>
                <div class="sharktor-category__breadcrumb">
                    <?php woocommerce_breadcrumb(); ?>
                </div>
            <?php endif; ?>

            <section class="sharktor-shop__head sharktor-category__head">
                <p class="sharktor-kicker">Product category</p>
                <h1><?php echo esc_html($term->name); ?></h1>
                <?php if ($description) : ?>
                    <div class="sharktor-category__description">
                        <?php echo wp_kses_post($description); ?>
                    </div>
                <?php else : ?>
                    <p><?php echo esc_html(sprintf(_n('%d product in this category.', '%d products in this category.', count($products), 'sharktor-storefront'), count($products))); ?></p>
                <?php endif; ?>
            </section>

            <section class="sharktor-products sharktor-category__products">
                <div class="sharktor-section-head">
                    <p class="sharktor-kicker">Browse</p>
                    <h2><?php echo esc_html(sprintf(_n('%d result', '%d results', count($products), 'sharktor-storefront'), count($products))); ?></h2>
                    <p>Products from this category with the shared basket controls.</p>
                </div>
                <div class="sharktor-product-grid">
                    <?php
                    if ($products) {
                        foreach ($products as $product) {
                            echo $this->product_card($product);
                        }
                    } else {
                        echo '<p class="sharktor-empty">No products found in this category yet.</p>';
                    }
                    ?>
                </div>
            </section>
        </main>
        <?php
        return ob_get_clean();
    }

    private function render_home_page() {
        $products = $this->get_products(self::META_HOME, [], 8);

        ob_start();
        ?>
        <main class="sharktor-front sharktor-front--home">
            <section class="sharktor-hero sharktor-hero--home">
                <div class="sharktor-hero__copy">
                    <p class="sharktor-kicker">Two brands. One basket.</p>
                    <h1>Fresh beer, loud labels, cozy gear.</h1>
                    <p>Shop Sharktor Brewing cans, packs, hot sauce, and Next Level Cozy merch in one shared checkout.</p>
                    <div class="sharktor-actions">
                        <a class="sharktor-button sharktor-button--primary" href="/sharktor-brewing/">Shop beer</a>
                        <a class="sharktor-button sharktor-button--ghost" href="/next-level-cozy/">Shop cozy</a>
                    </div>
                </div>
                <div class="sharktor-hero__brands" aria-label="Storefronts">
                    <?php echo $this->brand_card('Sharktor Brewing', 'Small batch beer from Amager', '/sharktor-brewing/', 'sharktor'); ?>
                    <?php echo $this->brand_card('Next Level Cozy', 'Clothing, socks, and merch', '/next-level-cozy/', 'nlc'); ?>
                </div>
            </section>

            <?php echo $this->render_product_section('Highlighted now', 'Feature products from either storefront and they appear here.', $products); ?>

            <section class="sharktor-front__split">
                <?php echo $this->mini_collection('Beer & More', 'ABV, style, can size, and the 3D can preview on beer pages.', '/product-category/sharktor-brewing/beers-more/'); ?>
                <?php echo $this->mini_collection('Clothing & Merch', 'Sizes, stock, shared cart, and DK/EU shipping.', '/product-category/next-level-cozy/'); ?>
                <?php echo $this->mini_collection('Mixed Basket', 'Beer and clothing can travel through one checkout flow.', '/cart/'); ?>
            </section>
        </main>
        <?php
        return ob_get_clean();
    }

    private function render_brand_page($brand) {
        $is_sharktor = $brand === 'sharktor';
        $meta = $is_sharktor ? self::META_SHARKTOR : self::META_NLC;
        $category = $is_sharktor ? 'sharktor-brewing' : 'next-level-cozy';
        $title = $is_sharktor ? 'Sharktor Brewing' : 'Next Level Cozy';
        $subtitle = $is_sharktor
            ? 'Colorful cans, crisp beer data, hot sauce, packs, and merch.'
            : 'Soft goods and strange little comforts, sharing checkout with the beer side.';
        $cta = $is_sharktor ? 'Browse beer' : 'Browse clothing';
        $products = $this->get_products($meta, [$category], 8);
        $featured_ids = array_map(static function ($product) {
            return $product instanceof WC_Product ? $product->get_id() : 0;
        }, $products);
        $latest = $this->get_products('', [$category], 8, array_filter($featured_ids));

        ob_start();
        ?>
        <main class="sharktor-front sharktor-front--<?php echo esc_attr($brand); ?>">
            <section class="sharktor-hero sharktor-hero--<?php echo esc_attr($brand); ?>">
                <div class="sharktor-hero__copy">
                    <p class="sharktor-kicker"><?php echo esc_html($is_sharktor ? 'Nano brewery from Amager' : 'Next Level Cozy storefront'); ?></p>
                    <h1><?php echo esc_html($title); ?></h1>
                    <p><?php echo esc_html($subtitle); ?></p>
                    <div class="sharktor-actions">
                        <a class="sharktor-button sharktor-button--primary" href="#featured-products"><?php echo esc_html($cta); ?></a>
                        <a class="sharktor-button sharktor-button--ghost" href="<?php echo esc_url($is_sharktor ? '/next-level-cozy/' : '/sharktor-brewing/'); ?>">
                            <?php echo esc_html($is_sharktor ? 'Visit Next Level Cozy' : 'Visit Sharktor Brewing'); ?>
                        </a>
                    </div>
                </div>
                <div class="sharktor-hero__poster" aria-hidden="true">
                    <span><?php echo esc_html($is_sharktor ? '44cl / 33cl' : 'S / M / L / XL'); ?></span>
                    <strong><?php echo esc_html($is_sharktor ? 'Fresh drops' : 'Cozy drops'); ?></strong>
                    <em><?php echo esc_html($is_sharktor ? 'Beer + merch' : 'Merch + beer'); ?></em>
                </div>
            </section>

            <div id="featured-products">
                <?php echo $this->render_product_section('Featured picks', 'Controlled from the product edit screen.', $products); ?>
            </div>

            <?php
            if ($latest) {
                echo $this->render_product_section('More to explore', 'Latest products from this storefront.', $latest);
            }
            ?>
        </main>
        <?php
        return ob_get_clean();
    }

    private function get_products($meta_key, array $categories, $limit, array $exclude_ids = []) {
        $query_args = [
            'status' => 'publish',
            'limit' => $limit,
            'orderby' => 'menu_order date',
            'order' => 'DESC',
            'return' => 'objects',
        ];

        if ($exclude_ids) {
            $query_args['exclude'] = array_values(array_unique(array_map('absint', $exclude_ids)));
        }

        if ($categories) {
            $query_args['category'] = $categories;
        }

        if ($meta_key) {
            $query_args['meta_key'] = $meta_key;
            $query_args['meta_value'] = 'yes';
        }

        $products = wc_get_products($query_args);

        if (!$products && $meta_key) {
            unset($query_args['meta_key'], $query_args['meta_value']);
            $query_args['featured'] = true;
            $products = wc_get_products($query_args);
        }

        if (!$products && $meta_key) {
            unset($query_args['featured']);
            $products = wc_get_products($query_args);
        }

        return $products;
    }

    private function get_shop_products(array $filters) {
        $categories = [];
        if ($filters['brand'] === 'sharktor') {
            $categories[] = 'sharktor-brewing';
        } elseif ($filters['brand'] === 'nlc') {
            $categories[] = 'next-level-cozy';
        }

        $products = $this->get_products('', $categories, 48);

        return array_values(array_filter($products, function ($product) use ($filters) {
            if (!$product instanceof WC_Product) {
                return false;
            }

            if ($filters['style'] !== '' && !$this->has_beer_style($product, $filters['style'])) {
                return false;
            }

            if ($filters['abv'] === 'below6' && !$this->is_below_abv($product, 6.0)) {
                return false;
            }

            if ($filters['abv'] === 'above6' && !$this->is_above_abv($product, 6.0)) {
                return false;
            }

            return true;
        }));
    }

    private function shop_filters() {
        $brand = isset($_GET['brand']) ? sanitize_key(wp_unslash($_GET['brand'])) : 'both';
        if (!array_key_exists($brand, $this->brand_filter_options())) {
            $brand = 'both';
        }

        $style = isset($_GET['style']) ? sanitize_key(wp_unslash($_GET['style'])) : '';
        $style_options = $this->beer_style_filter_options();
        if ($style !== '' && !array_key_exists($style, $style_options)) {
            $style = '';
        }

        $abv = isset($_GET['abv']) ? sanitize_key(wp_unslash($_GET['abv'])) : '';
        if (!in_array($abv, ['', 'below6', 'above6'], true)) {
            $abv = '';
        }

        return [
            'brand' => $brand,
            'style' => $style,
            'abv' => $abv,
        ];
    }

    private function brand_filter_options() {
        return [
            'both' => 'Both',
            'sharktor' => 'Sharktor Brewing',
            'nlc' => 'Next Level Cozy',
        ];
    }

    private function beer_style_filter_options() {
        $terms = get_terms([
            'taxonomy' => 'pa_beer-style',
            'hide_empty' => true,
            'orderby' => 'name',
            'order' => 'ASC',
        ]);

        if (is_wp_error($terms) || !$terms) {
            return [];
        }

        $options = [];
        foreach ($terms as $term) {
            $options[$term->slug] = $term->name;
        }

        return $options;
    }

    private function shop_results_title(array $filters, $count) {
        $brand_label = $this->brand_filter_options()[$filters['brand']] ?? 'Both';
        return sprintf('%s products (%d)', $brand_label, $count);
    }

    private function shop_results_intro(array $filters) {
        $parts = [];
        if ($filters['style'] !== '') {
            $style_options = $this->beer_style_filter_options();
            $parts[] = ($style_options[$filters['style']] ?? $filters['style']) . ' beers';
        }
        if ($filters['abv'] === 'below6') {
            $parts[] = 'below 6% ABV';
        } elseif ($filters['abv'] === 'above6') {
            $parts[] = 'above 6% ABV';
        }

        return $parts ? 'Showing ' . implode(' and ', $parts) . '.' : 'Use the filters to narrow the shared shop.';
    }

    private function render_product_section($title, $intro, array $products) {
        ob_start();
        ?>
        <section class="sharktor-products">
            <div class="sharktor-section-head">
                <p class="sharktor-kicker">Store picks</p>
                <h2><?php echo esc_html($title); ?></h2>
                <p><?php echo esc_html($intro); ?></p>
            </div>
            <div class="sharktor-product-grid">
                <?php
                if ($products) {
                    foreach ($products as $product) {
                        echo $this->product_card($product);
                    }
                } else {
                    echo '<p class="sharktor-empty">No products found yet.</p>';
                }
                ?>
            </div>
        </section>
        <?php
        return ob_get_clean();
    }

    private function product_card(WC_Product $product) {
        $image = $product->get_image('woocommerce_thumbnail');
        $abv = $this->abv($product);
        $style = $this->beer_style($product);
        $can_size = $this->attribute($product, 'pa_can-size');
        $sizes = $this->attribute($product, 'pa_size');
        $tags = array_filter([$style, $abv, $can_size ?: $sizes]);
        $card_classes = ['sharktor-product-card'];
        $style_class = $this->beer_style_class($product, $style);
        if ($style_class) {
            $card_classes[] = $style_class;
        }

        ob_start();
        ?>
        <article class="<?php echo esc_attr(implode(' ', $card_classes)); ?>">
            <a class="sharktor-product-card__image" href="<?php echo esc_url($product->get_permalink()); ?>">
                <?php echo $image; ?>
            </a>
            <div class="sharktor-product-card__body">
                <div class="sharktor-product-card__tags">
                    <?php foreach ($tags as $tag) : ?>
                        <span><?php echo esc_html($tag); ?></span>
                    <?php endforeach; ?>
                </div>
                <h3><a href="<?php echo esc_url($product->get_permalink()); ?>"><?php echo esc_html($product->get_name()); ?></a></h3>
                <p><?php echo wp_kses_post(wp_trim_words($product->get_short_description(), 18)); ?></p>
                <div class="sharktor-product-card__foot">
                    <strong><?php echo wp_kses_post($product->get_price_html()); ?></strong>
                    <?php echo $this->card_cart_control($product); ?>
                </div>
            </div>
        </article>
        <?php
        return ob_get_clean();
    }

    private function brand_card($title, $text, $url, $tone) {
        ob_start();
        ?>
        <a class="sharktor-brand-card sharktor-brand-card--<?php echo esc_attr($tone); ?>" href="<?php echo esc_url($url); ?>">
            <span><?php echo esc_html($title); ?></span>
            <strong><?php echo esc_html($text); ?></strong>
        </a>
        <?php
        return ob_get_clean();
    }

    private function mini_collection($title, $text, $url) {
        ob_start();
        ?>
        <a class="sharktor-mini" href="<?php echo esc_url($url); ?>">
            <span><?php echo esc_html($title); ?></span>
            <p><?php echo esc_html($text); ?></p>
        </a>
        <?php
        return ob_get_clean();
    }

    private function attribute(WC_Product $product, $taxonomy) {
        $value = $product->get_attribute($taxonomy);
        return is_string($value) ? wp_strip_all_tags($value) : '';
    }

    private function beer_style(WC_Product $product) {
        foreach (['pa_beer-style', 'pa_style'] as $taxonomy) {
            $value = $this->attribute($product, $taxonomy);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    private function card_cart_control(WC_Product $product) {
        if (!$product->is_purchasable() || !$product->is_in_stock()) {
            return '';
        }

        if (!$product->is_type('simple')) {
            return sprintf(
                '<a class="sharktor-product-card__select" href="%s">%s</a>',
                esc_url($product->get_permalink()),
                esc_html__('Select size', 'sharktor-storefront')
            );
        }

        $quantity = $this->cart_product_quantity($product->get_id());
        $is_active = $quantity > 0;

        return sprintf(
            '<div class="sharktor-card-cart%s" data-product-id="%d" data-quantity="%d" data-nonce="%s"><button class="sharktor-card-cart__quick" type="button">%s</button><div class="sharktor-card-cart__stepper" aria-label="%s"><button class="sharktor-card-cart__minus" type="button" aria-label="%s">-</button><span class="sharktor-card-cart__count">%d</span><button class="sharktor-card-cart__plus" type="button" aria-label="%s">+</button></div></div>',
            $is_active ? ' is-active' : '',
            esc_attr($product->get_id()),
            esc_attr($quantity),
            esc_attr(wp_create_nonce('sharktor_storefront_cart')),
            esc_html__('Quick add', 'sharktor-storefront'),
            esc_attr(sprintf(__('Cart quantity for %s', 'sharktor-storefront'), $product->get_name())),
            esc_attr__('Remove one', 'sharktor-storefront'),
            esc_html($quantity),
            esc_attr__('Add one', 'sharktor-storefront')
        );
    }

    public function set_cart_quantity() {
        check_ajax_referer('sharktor_storefront_cart', 'nonce');

        if (function_exists('wc_load_cart') && (!function_exists('WC') || !WC()->cart)) {
            wc_load_cart();
        }

        if (!class_exists('WooCommerce') || !WC()->cart) {
            wp_send_json_error(['message' => __('Cart is unavailable.', 'sharktor-storefront')], 400);
        }

        if (WC()->session) {
            WC()->session->set_customer_session_cookie(true);
        }

        $product_id = isset($_POST['product_id']) ? absint(wp_unslash($_POST['product_id'])) : 0;
        $quantity = isset($_POST['quantity']) ? max(0, absint(wp_unslash($_POST['quantity']))) : 0;
        $product = $product_id ? wc_get_product($product_id) : null;

        if (!$product instanceof WC_Product || !$product->is_type('simple') || !$product->is_purchasable()) {
            wp_send_json_error(['message' => __('This product needs to be opened before adding.', 'sharktor-storefront')], 400);
        }

        $cart_item_key = $this->cart_item_key($product_id);

        if ($quantity <= 0) {
            if ($cart_item_key) {
                WC()->cart->remove_cart_item($cart_item_key);
            }
        } elseif ($cart_item_key) {
            WC()->cart->set_quantity($cart_item_key, $quantity, true);
        } else {
            WC()->cart->add_to_cart($product_id, $quantity);
        }

        WC()->cart->calculate_totals();

        wp_send_json_success([
            'quantity' => $this->cart_product_quantity($product_id),
            'cartCount' => WC()->cart->get_cart_contents_count(),
        ]);
    }

    private function cart_product_quantity($product_id) {
        if (!function_exists('WC') || !WC()->cart) {
            return 0;
        }

        $quantity = 0;
        foreach (WC()->cart->get_cart() as $item) {
            if ((int) ($item['product_id'] ?? 0) === (int) $product_id && empty($item['variation_id'])) {
                $quantity += (int) ($item['quantity'] ?? 0);
            }
        }

        return $quantity;
    }

    private function cart_item_key($product_id) {
        if (!function_exists('WC') || !WC()->cart) {
            return '';
        }

        foreach (WC()->cart->get_cart() as $key => $item) {
            if ((int) ($item['product_id'] ?? 0) === (int) $product_id && empty($item['variation_id'])) {
                return $key;
            }
        }

        return '';
    }

    private function abv(WC_Product $product) {
        $value = $product->get_meta(self::META_ABV, true);
        if (is_string($value) && trim($value) !== '') {
            return wp_strip_all_tags($value);
        }

        return $this->attribute($product, 'pa_abv');
    }

    private function has_beer_style(WC_Product $product, $style_slug) {
        return has_term($style_slug, 'pa_beer-style', $product->get_id());
    }

    private function is_below_abv(WC_Product $product, $limit) {
        $abv = $this->abv_number($product);
        return $abv !== null && $abv < $limit;
    }

    private function is_above_abv(WC_Product $product, $limit) {
        $abv = $this->abv_number($product);
        return $abv !== null && $abv > $limit;
    }

    private function abv_number(WC_Product $product) {
        $abv = str_replace(',', '.', $this->abv($product));
        if (preg_match('/\d+(?:\.\d+)?/', $abv, $match)) {
            return (float) $match[0];
        }

        return null;
    }

    private function beer_style_class(WC_Product $product, $style) {
        if (!$this->is_beer_product($product)) {
            return '';
        }

        $normalized = strtolower(remove_accents(implode(' ', array_filter([
            (string) $style,
            $product->get_name(),
            wp_strip_all_tags($product->get_short_description()),
        ]))));

        if (preg_match('/\b(neipa|dipa|ipa)\b/', $normalized)) {
            return 'sharktor-product-card--beer-ipa';
        }

        if (strpos($normalized, 'sour') !== false) {
            return 'sharktor-product-card--beer-sour';
        }

        if (strpos($normalized, 'stout') !== false) {
            return 'sharktor-product-card--beer-stout';
        }

        if (strpos($normalized, 'kolsch') !== false) {
            return 'sharktor-product-card--beer-crisp';
        }

        if (
            strpos($normalized, 'pilsner') !== false ||
            strpos($normalized, 'lager') !== false ||
            strpos($normalized, 'larger') !== false
        ) {
            return 'sharktor-product-card--beer-lager';
        }

        return '';
    }

    private function is_beer_product(WC_Product $product) {
        $product_id = $product->get_id();

        return has_term(['beers-more', 'beer-packs'], 'product_cat', $product_id) ||
            (bool) ($this->abv($product) || $product->get_attribute('pa_can-size') || $this->beer_style($product));
    }
}

register_activation_hook(__FILE__, ['Sharktor_Storefront', 'activate']);
register_deactivation_hook(__FILE__, ['Sharktor_Storefront', 'deactivate']);

new Sharktor_Storefront();
