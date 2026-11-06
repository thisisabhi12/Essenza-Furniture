<?php
/**
 * Plugin Name: Essenza - Instant Store Launch & Coming Soon Disabler
 * Description: Guarantees WooCommerce Coming Soon / Site Launch restrictions are disabled so cart, checkout, and store pages are live for all clients.
 *
 * @package Essenza
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// 1. Force WooCommerce to report store as live at the option filter level
add_filter( 'pre_option_woocommerce_coming_soon', static function() {
    return 'no';
}, 1 );

add_filter( 'pre_option_woocommerce_store_pages_only', static function() {
    return 'no';
}, 1 );

// 2. Bypass Coming Soon filter
add_filter( 'woocommerce_coming_soon_exclude', '__return_true', 999 );

// 3. Ensure database options and classic page shortcodes are permanently set
add_action( 'init', static function() {
    if ( 'no' !== get_option( 'woocommerce_coming_soon' ) ) {
        update_option( 'woocommerce_coming_soon', 'no' );
    }
    if ( 'no' !== get_option( 'woocommerce_store_pages_only' ) ) {
        update_option( 'woocommerce_store_pages_only', 'no' );
    }

    // Ensure Cart page uses classic shortcode [woocommerce_cart] to render custom theme template
    if ( function_exists( 'wc_get_page_id' ) ) {
        $cart_page_id = wc_get_page_id( 'cart' );
        if ( $cart_page_id > 0 ) {
            $cart_post = get_post( $cart_page_id );
            if ( $cart_post && ! has_shortcode( $cart_post->post_content, 'woocommerce_cart' ) ) {
                wp_update_post( [
                    'ID'           => $cart_page_id,
                    'post_content' => '[woocommerce_cart]',
                ] );
            }
        }

        // Ensure Checkout page uses classic shortcode [woocommerce_checkout]
        $checkout_page_id = wc_get_page_id( 'checkout' );
        if ( $checkout_page_id > 0 ) {
            $checkout_post = get_post( $checkout_page_id );
            if ( $checkout_post && ! has_shortcode( $checkout_post->post_content, 'woocommerce_checkout' ) ) {
                wp_update_post( [
                    'ID'           => $checkout_page_id,
                    'post_content' => '[woocommerce_checkout]',
                ] );
            }
        }
    }
}, 1 );

