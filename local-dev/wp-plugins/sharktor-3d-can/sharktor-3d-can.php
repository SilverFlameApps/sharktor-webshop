<?php
/**
 * Plugin Name: Sharktor 3D Can Preview
 * Description: Adds a lightweight 3D can preview to WooCommerce beer product pages.
 * Version: 0.1.8
 * Author: Sharktor Local Prototype
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Sharktor_3D_Can_Preview {
    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'register_assets']);
        add_action('wp_footer', [$this, 'render_viewer']);
    }

    public function register_assets() {
        wp_register_style(
            'sharktor-3d-can',
            plugins_url('assets/can-viewer.css', __FILE__),
            [],
            '0.1.8'
        );

        wp_register_script(
            'sharktor-3d-can',
            plugins_url('assets/can-viewer.js', __FILE__),
            [],
            '0.1.8',
            true
        );
    }

    public function render_viewer() {
        if (!function_exists('is_product') || !is_product()) {
            return;
        }

        global $product;

        if (!$product instanceof WC_Product || !$this->is_beer_product($product)) {
            return;
        }

        $image_id = $product->get_image_id();
        if (!$image_id) {
            return;
        }

        $image_url = wp_get_attachment_image_url($image_id, 'full');
        if (!$image_url) {
            return;
        }

        wp_enqueue_style('sharktor-3d-can');
        wp_enqueue_script('sharktor-3d-can');

        $can_size = $this->get_attribute_text($product, 'pa_can-size');
        $abv = $this->get_abv_text($product);
        $style = $this->get_attribute_text($product, 'pa_style');

        printf(
            '<template id="sharktor-3d-can-template"><section class="sharktor-3d-can" aria-label="%s"><div class="sharktor-3d-can__stage" data-sharktor-can data-label-src="%s" data-product-name="%s" data-style="%s" data-abv="%s" data-can-size="%s"><div class="sharktor-3d-can__loading">Loading 3D can...</div></div><p class="sharktor-3d-can__hint">Drag to rotate</p></section></template>',
            esc_attr__('3D can preview', 'sharktor-3d-can'),
            esc_url($image_url),
            esc_attr($product->get_name()),
            esc_attr($style),
            esc_attr($abv),
            esc_attr($can_size)
        );
    }

    private function is_beer_product(WC_Product $product) {
        $product_id = $product->get_id();

        if (has_term(['beers-more', 'beer-packs'], 'product_cat', $product_id)) {
            return true;
        }

        return (bool) (
            $product->get_attribute('pa_abv') ||
            $product->get_meta('_sharktor_abv_text', true) ||
            $product->get_attribute('pa_can-size') ||
            $product->get_attribute('pa_style')
        );
    }

    private function get_attribute_text(WC_Product $product, $taxonomy) {
        $value = $product->get_attribute($taxonomy);
        return is_string($value) ? wp_strip_all_tags($value) : '';
    }

    private function get_abv_text(WC_Product $product) {
        $value = $product->get_meta('_sharktor_abv_text', true);
        if (is_string($value) && trim($value) !== '') {
            return wp_strip_all_tags($value);
        }

        return $this->get_attribute_text($product, 'pa_abv');
    }
}

new Sharktor_3D_Can_Preview();
