<?php
/**
 * Essenza Furniture Luxury Theme - Core Functions
 *
 * @package Essenza_Theme
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Theme Setup & WooCommerce Support
 */
function essenza_theme_setup() {
    // Document title tag management
    add_theme_support( 'title-tag' );

    // Featured images support
    add_theme_support( 'post-thumbnails' );

    // HTML5 markup support
    add_theme_support( 'html5', [
        'search-form',
        'comment-form',
        'comment-list',
        'gallery',
        'caption',
        'style',
        'script',
    ] );

    // Core WooCommerce Theme Support
    add_theme_support( 'woocommerce', [
        'thumbnail_image_width' => 600,
        'single_image_width'    => 1000,
        'product_grid'          => [
            'default_rows'    => 4,
            'min_rows'        => 2,
            'max_rows'        => 8,
            'default_columns' => 4,
            'min_columns'     => 1,
            'max_columns'     => 4,
        ],
    ] );

    // Modern WooCommerce Product Gallery Zoom, Lightbox, and Slider
    add_theme_support( 'wc-product-gallery-zoom' );
    add_theme_support( 'wc-product-gallery-lightbox' );
    add_theme_support( 'wc-product-gallery-slider' );

    // Register Nav Menus
    register_nav_menus( [
        'primary' => __( 'Primary Luxury Navigation', 'essenza-theme' ),
        'footer'  => __( 'Footer Navigation', 'essenza-theme' ),
    ] );
}
add_action( 'after_setup_theme', 'essenza_theme_setup' );

/**
 * Strip Default Cluttered WooCommerce Hooks (Breadcrumbs, Sidebar)
 */
function essenza_clean_woocommerce_defaults() {
    // Remove default breadcrumbs
    remove_action( 'woocommerce_before_main_content', 'woocommerce_breadcrumb', 20 );

    // Remove default sidebar
    remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );
}
add_action( 'init', 'essenza_clean_woocommerce_defaults' );

/**
 * Enqueue Luxury Fonts, Styles, and Scripts
 */
function essenza_enqueue_assets() {
    // 1. Google Fonts: Cormorant Garamond (Editorial Serif) & Plus Jakarta Sans (Clean Modern Sans)
    wp_enqueue_style(
        'essenza-google-fonts',
        'https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap',
        [],
        null
    );

    // 2. Main Theme Stylesheet (Auto Cache-Busting via filemtime)
    $style_path = get_stylesheet_directory() . '/style.css';
    $style_ver  = file_exists( $style_path ) ? (string) filemtime( $style_path ) : '1.0.1';
    wp_enqueue_style(
        'essenza-theme-style',
        get_stylesheet_uri(),
        [ 'essenza-google-fonts' ],
        $style_ver
    );

    // 3. Theme JavaScript & Off-Canvas Cart Controller
    $js_path = get_template_directory() . '/assets/js/main.js';
    $js_ver  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.1';
    wp_enqueue_script(
        'essenza-main-js',
        get_template_directory_uri() . '/assets/js/main.js',
        [ 'jquery' ],
        $js_ver,
        true
    );

    // Localize Script for AJAX Cart Interaction
    wp_localize_script( 'essenza-main-js', 'essenza_params', [
        'ajax_url'        => admin_url( 'admin-ajax.php' ),
        'wc_ajax_url'     => WC_AJAX::get_endpoint( '%%endpoint%%' ),
        'cart_url'        => wc_get_cart_url(),
        'checkout_url'    => wc_get_checkout_url(),
        'is_cart'         => is_cart(),
        'is_checkout'     => is_checkout(),
    ] );
}
add_action( 'wp_enqueue_scripts', 'essenza_enqueue_assets' );

/**
 * AJAX Mini-Cart Fragments Refresh
 * Updates both the cart counter and the drawer contents dynamically when items are added.
 */
function essenza_cart_fragments( $fragments ) {
    $cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;

    // Refresh Counter Badge
    $fragments['span.essenza-cart-count'] = '<span class="essenza-cart-count">' . esc_html( $cart_count ) . '</span>';

    // Refresh Drawer Mini-Cart HTML
    ob_start();
    echo '<div class="widget_shopping_cart_content">';
    woocommerce_mini_cart();
    echo '</div>';
    $fragments['div.widget_shopping_cart_content'] = ob_get_clean();

    return $fragments;
}
add_filter( 'woocommerce_add_to_cart_fragments', 'essenza_cart_fragments' );

/**
 * Helper: Render Sourcing Origin Badge (Synchronized with Essenza Fulfillment Core)
 */
function essenza_get_product_origin_badge( $product_id ) {
    $origin_raw = get_post_meta( $product_id, '_essenza_origin_source', true ) ?: get_post_meta( $product_id, '_essenza_origin_type', true ) ?: 'warehouse';

    if ( class_exists( 'Essenza_Fulfillment_Core' ) ) {
        $info = Essenza_Fulfillment_Core::get_origin_info( $origin_raw );
        return sprintf(
            '<span class="essenza-origin-badge origin-%s">%s %s</span>',
            esc_attr( $info['key'] ),
            esc_html( $info['icon'] ),
            esc_html( $info['short_title'] )
        );
    }

    $origin = match ( $origin_raw ) {
        'overseas_import', 'import'           => 'overseas_import',
        'external_supplier', 'local_supplier' => 'external_supplier',
        default                               => 'warehouse',
    };

    $name = match ( $origin ) {
        'overseas_import'   => __( 'Custom Import', 'essenza-theme' ),
        'external_supplier' => __( 'Artisan Order', 'essenza-theme' ),
        default             => __( 'In Stock', 'essenza-theme' ),
    };

    $icon = match ( $origin ) {
        'overseas_import'   => '🚢',
        'external_supplier' => '🔨',
        default             => '⚡',
    };

    return sprintf(
        '<span class="essenza-origin-badge origin-%s">%s %s</span>',
        esc_attr( $origin ),
        esc_html( $icon ),
        esc_html( $name )
    );
}

/**
 * Currency Normalization: Force Australian Dollars (AUD / $)
 */
function essenza_force_aud_currency( $currency ) {
    return 'AUD';
}
add_filter( 'woocommerce_currency', 'essenza_force_aud_currency', 999 );

function essenza_force_aud_symbol( $currency_symbol, $currency ) {
    if ( 'AUD' === $currency ) {
        return '$';
    }
    return $currency_symbol;
}
add_filter( 'woocommerce_currency_symbol', 'essenza_force_aud_symbol', 999, 2 );

function essenza_force_aud_price_format( $format, $currency_pos ) {
    return '$%2$s AUD';
}
add_filter( 'woocommerce_price_format', 'essenza_force_aud_price_format', 999, 2 );

/**
 * Enable Client Registration on My Account Page by Default
 */
function essenza_enable_myaccount_registration() {
    return 'yes';
}
add_filter( 'pre_option_woocommerce_enable_myaccount_registration', 'essenza_enable_myaccount_registration' );

/**
 * Permanently Disable WooCommerce Coming Soon / Launch Restrictions
 */
add_filter( 'pre_option_woocommerce_coming_soon', static fn() => 'no', 1 );
add_filter( 'pre_option_woocommerce_store_pages_only', static fn() => 'no', 1 );
add_filter( 'woocommerce_coming_soon_exclude', '__return_true', 999 );

/**
 * Customize My Account Menu Items (Remove Downloads, Polish Labels for Luxury Furniture)
 */
function essenza_customize_account_menu_items( $items ) {
    unset( $items['downloads'] ); // Remove irrelevant digital downloads for physical furniture store

    if ( isset( $items['dashboard'] ) ) {
        $items['dashboard'] = __( 'Dashboard', 'essenza-theme' );
    }
    if ( isset( $items['orders'] ) ) {
        $items['orders'] = __( 'Commissions & Orders', 'essenza-theme' );
    }
    if ( isset( $items['edit-address'] ) ) {
        $items['edit-address'] = __( 'Delivery Addresses', 'essenza-theme' );
    }
    if ( isset( $items['edit-account'] ) ) {
        $items['edit-account'] = __( 'Account Security', 'essenza-theme' );
    }
    if ( isset( $items['customer-logout'] ) ) {
        $items['customer-logout'] = __( 'Sign Out', 'essenza-theme' );
    }

    return $items;
}
add_filter( 'woocommerce_account_menu_items', 'essenza_customize_account_menu_items', 99 );

/**
 * Load Enterprise Admin Dashboard Management Suite
 */
require_once get_template_directory() . '/inc/class-essenza-admin-dashboard.php';

/**
 * Ensure Multi-Origin Fulfillment Core Engine is Initialized
 */
if ( ! class_exists( 'Essenza_Fulfillment_Core' ) && file_exists( WP_PLUGIN_DIR . '/essenza-fulfillment-core/essenza-fulfillment-core.php' ) ) {
    require_once WP_PLUGIN_DIR . '/essenza-fulfillment-core/essenza-fulfillment-core.php';
}

/**
 * 1. Polyfill window.crypto.randomUUID for non-HTTPS / Local Development
 * Prevents third-party marketing scripts (Reddit, Snapchat) from throwing uncaught TypeErrors
 * that break checkout event dispatching and unblocking.
 */
function essenza_crypto_random_uuid_polyfill() {
    ?>
    <script>
    if (typeof window.crypto === 'undefined') { window.crypto = {}; }
    if (typeof window.crypto.randomUUID !== 'function') {
        window.crypto.randomUUID = function() {
            return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function(c) {
                var r = Math.random() * 16 | 0, v = c === 'x' ? r : (r & 0x3 | 0x8);
                return v.toString(16);
            });
        };
    }
    </script>
    <?php
}
add_action( 'wp_head', 'essenza_crypto_random_uuid_polyfill', 1 );

/**
 * 2. Dequeue Conflicting UPE & Express Checkout Scripts from Official Stripe Plugin
 * Prevents woocommerce-gateway-stripe from placing infinite blockUI spinners on #order_review
 * when essenza_stripe is the active luxury gateway.
 */
function essenza_cleanup_conflicting_stripe_assets() {
    wp_dequeue_script( 'wc-stripe-upe-classic' );
    wp_deregister_script( 'wc-stripe-upe-classic' );
    wp_dequeue_script( 'wc_stripe_express_checkout' );
    wp_dequeue_script( 'woocommerce_stripe' );
}
add_action( 'wp_enqueue_scripts', 'essenza_cleanup_conflicting_stripe_assets', 999 );

/**
 * 3. Clean Order Review Fragments
 * Strips conflicting extraneous fragment wrappers from third-party Stripe plugins
 * so standard WooCommerce unblock() completes cleanly.
 */
function essenza_clean_order_review_fragments( $fragments ) {
    if ( isset( $fragments['#wc-stripe-checkout-session-data'] ) ) {
        unset( $fragments['#wc-stripe-checkout-session-data'] );
    }
    return $fragments;
}
add_filter( 'woocommerce_update_order_review_fragments', 'essenza_clean_order_review_fragments', 999 );
