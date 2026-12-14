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

    // Localize Script for AJAX Cart & Live Search Interaction
    wp_localize_script( 'essenza-main-js', 'essenza_params', [
        'ajax_url'        => admin_url( 'admin-ajax.php' ),
        'wc_ajax_url'     => WC_AJAX::get_endpoint( '%%endpoint%%' ),
        'cart_url'        => wc_get_cart_url(),
        'checkout_url'    => wc_get_checkout_url(),
        'home_url'        => home_url( '/' ),
        'search_nonce'    => wp_create_nonce( 'essenza_live_search_nonce' ),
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
 * Load Enterprise Admin Dashboard Management Suite & Live Product Search
 */
require_once get_template_directory() . '/inc/class-essenza-admin-dashboard.php';
require_once get_template_directory() . '/inc/ajax-search.php';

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

/**
 * Set WooCommerce Archive Pagination to 24 Products Per Page
 */
add_filter( 'loop_shop_per_page', static function () {
    return 24;
}, 20 );

/**
 * Resolve WooCommerce product category URL safely by slug.
 */
function essenza_product_cat_url( string $slug ): string {
    $link = get_term_link( $slug, 'product_cat' );
    if ( ! is_wp_error( $link ) && is_string( $link ) ) {
        return $link;
    }
    return add_query_arg( 'product_cat', $slug, wc_get_page_permalink( 'shop' ) );
}

/**
 * Shared 5-Column Office Furniture Mega Menu & Category Hierarchy Structure
 */
function essenza_get_office_furniture_menu_columns(): array {
    return [
        [
            [
                'label' => 'Desking',
                'slug'  => 'desking',
                'items' => [
                    ['label' => 'Standalone Workstations',        'slug' => 'standalone-workstations'],
                    ['label' => 'Height Adjustable Workstations', 'slug' => 'height-adjustable-workstations'],
                    ['label' => 'Corner Workstations',            'slug' => 'corner-workstations'],
                    ['label' => 'Modular Workstations',           'slug' => 'modular-workstations'],
                    ['label' => 'Desk Components & Screens',      'slug' => 'desk-components-screens'],
                    ['label' => 'Desk Pedestals & Caddies',       'slug' => 'desking-desk-pedestals-caddies'],
                ],
            ],
            [
                'label' => 'Storage',
                'slug'  => 'storage',
                'items' => [
                    ['label' => 'Lockers',                           'slug' => 'lockers'],
                    ['label' => 'Cupboards, Tambours & Accessories', 'slug' => 'cupboards-tambours-accessories'],
                    ['label' => 'Filing Cabinets',                   'slug' => 'filing-cabinets'],
                    ['label' => 'Desk Pedestals & Caddies',          'slug' => 'storage-desk-pedestals-caddies'],
                    ['label' => 'Pigeon Hole Units',                 'slug' => 'pigeon-hole-units'],
                    ['label' => 'Desk Hutch',                        'slug' => 'desk-hutch'],
                    ['label' => 'Bookcase',                          'slug' => 'bookcase'],
                    ['label' => 'Wall Units & Credenzas',            'slug' => 'wall-units-credenzas'],
                    ['label' => 'Trolleys',                          'slug' => 'storage-trolleys'],
                ],
            ],
        ],
        [
            [
                'label' => 'Tables',
                'slug'  => 'tables',
                'items' => [
                    ['label' => 'Meeting & General Purpose Tables', 'slug' => 'meeting-general-purpose-tables'],
                    ['label' => 'Boardroom Tables',                 'slug' => 'boardroom-tables'],
                    ['label' => 'Coffee & Side Tables',             'slug' => 'coffee-side-tables'],
                    ['label' => 'High Bar Tables',                  'slug' => 'high-bar-tables'],
                    ['label' => 'Folding & Flip Top',               'slug' => 'folding-flip-top'],
                    ['label' => 'Table Components',                 'slug' => 'table-components'],
                ],
            ],
            [
                'label' => 'Accessories',
                'slug'  => 'accessories',
                'items' => [
                    ['label' => 'Privacy Screens',         'slug' => 'privacy-screens'],
                    ['label' => 'Whiteboards & Pinboards', 'slug' => 'whiteboards-pinboards'],
                    ['label' => 'Monitor Arms',            'slug' => 'monitor-arms'],
                    ['label' => 'Rapid Wiring',            'slug' => 'rapid-wiring'],
                    ['label' => 'Lecterns',                'slug' => 'lecterns'],
                    ['label' => 'Gardens & Greenery',      'slug' => 'accessories-gardens-greenery'],
                    ['label' => 'Trolleys',                'slug' => 'accessories-trolleys'],
                ],
            ],
        ],
        [
            [
                'label' => 'Seating',
                'slug'  => 'seating',
                'items' => [
                    ['label' => 'Executive Chairs',          'slug' => 'executive-chairs'],
                    ['label' => 'Operator Chairs',           'slug' => 'operator-chairs'],
                    ['label' => 'Mesh Chairs',               'slug' => 'mesh-chairs'],
                    ['label' => 'Lounge Chairs',             'slug' => 'seating-lounge-chairs'],
                    ['label' => 'Visitor Chairs',            'slug' => 'seating-visitor-chairs'],
                    ['label' => 'Conference & Event Chairs', 'slug' => 'conference-event-chairs'],
                    ['label' => 'Hospitality Chairs',        'slug' => 'hospitality-chairs'],
                    ['label' => 'Stools',                    'slug' => 'stools'],
                    ['label' => 'Ottomans',                  'slug' => 'seating-ottomans'],
                    ['label' => 'Chair Components',          'slug' => 'chair-components'],
                ],
            ],
        ],
        [
            [
                'label' => 'Reception',
                'slug'  => 'reception',
                'items' => [
                    ['label' => 'Reception Counters', 'slug' => 'reception-counters'],
                    ['label' => 'Ottomans',           'slug' => 'reception-ottomans'],
                    ['label' => 'Visitor Chairs',     'slug' => 'reception-visitor-chairs'],
                    ['label' => 'Lounge Chairs',      'slug' => 'reception-lounge-chairs'],
                    ['label' => 'Gardens & Greenery', 'slug' => 'reception-gardens-greenery'],
                ],
            ],
            [
                'label' => 'Browse',
                'slug'  => 'browse',
                'items' => [
                    ['label' => 'By Collection',     'slug' => 'by-collection'],
                    ['label' => 'Custom Collection', 'slug' => 'custom-collection'],
                    ['label' => 'New Release',       'slug' => 'new-release'],
                    ['label' => 'SALE ITEMS',        'slug' => 'sale-items'],
                ],
            ],
        ],
        [
            [
                'label' => 'Acouline',
                'slug'  => 'acouline',
                'items' => [
                    ['label' => 'Wall Panels',               'slug' => 'wall-panels'],
                    ['label' => 'Ceiling Panels & Tiles',    'slug' => 'ceiling-panels-tiles'],
                    ['label' => 'Workstation Screens',       'slug' => 'workstation-screens'],
                    ['label' => 'Eco Panel Pinboards',       'slug' => 'eco-panel-pinboards'],
                    ['label' => 'Hanging Screens',           'slug' => 'hanging-screens'],
                    ['label' => 'Quickmount Acoustic Tiles', 'slug' => 'quickmount-acoustic-tiles'],
                ],
            ],
            [
                'label' => 'Acoustic Pods',
                'slug'  => 'acoustic-pods',
                'items' => [
                    ['label' => 'B.Quiet Acoustic Pods', 'slug' => 'b-quiet-acoustic-pods'],
                ],
            ],
        ],
    ];
}

/**
 * Render Subcategory Filter Pills on Product Category Archive Pages
 */
function essenza_render_category_filter_pills(): void {
    if ( ! function_exists( 'is_product_category' ) || ! is_product_category() ) {
        return;
    }
    $current_term = get_queried_object();
    if ( ! $current_term || is_wp_error( $current_term ) ) {
        return;
    }
    $child_cats = get_terms( [
        'taxonomy'   => 'product_cat',
        'parent'     => (int) $current_term->term_id,
        'hide_empty' => true,
    ] );
    $parent_term = $current_term->parent ? get_term( (int) $current_term->parent, 'product_cat' ) : null;
    if ( empty( $child_cats ) && $parent_term && ! is_wp_error( $parent_term ) ) {
        $child_cats = get_terms( [
            'taxonomy'   => 'product_cat',
            'parent'     => (int) $parent_term->term_id,
            'hide_empty' => true,
        ] );
    }
    if ( is_wp_error( $child_cats ) || empty( $child_cats ) ) {
        return;
    }
    ?>
    <nav class="essenza-subcat-pills" aria-label="<?php esc_attr_e( 'Category Filters', 'essenza-theme' ); ?>">
        <?php if ( $parent_term && ! is_wp_error( $parent_term ) ) : ?>
            <a href="<?php echo esc_url( get_term_link( $parent_term ) ); ?>" class="essenza-subcat-pill essenza-subcat-pill--back">
                &larr; <?php echo esc_html( $parent_term->name ); ?>
            </a>
        <?php endif; ?>
        <?php foreach ( $child_cats as $cc ) :
            $is_curr = ( (int) $cc->term_id === (int) $current_term->term_id );
            ?>
            <a href="<?php echo esc_url( get_term_link( $cc ) ); ?>"
               class="essenza-subcat-pill<?php echo $is_curr ? ' is-active' : ''; ?>">
                <span><?php echo esc_html( $cc->name ); ?></span>
                <span class="essenza-subcat-count"><?php echo (int) $cc->count; ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <?php
}
add_action( 'woocommerce_archive_description', 'essenza_render_category_filter_pills', 15 );

/**
 * Core Merchandising & Offer Group Definitions under parent `product_cat` "Offers".
 */
function essenza_core_offer_definitions(): array {
    return [
        'sale'         => 'SALE',
        'clearance'    => 'CLEARANCE',
        'in-stock-now' => 'IN STOCK NOW',
        'new-arrivals' => 'NEW ARRIVALS',
        'christmas'    => 'CHRISTMAS',
    ];
}

/**
 * Ensure parent `Offers` (`offers`) category and the 5 core merchandising child terms exist.
 */
function essenza_ensure_offers_taxonomy_tree( bool $force = false ): int {
    if ( ! taxonomy_exists( 'product_cat' ) ) {
        return 0;
    }

    $offers_term = get_term_by( 'slug', 'offers', 'product_cat' );
    if ( ! $offers_term || is_wp_error( $offers_term ) ) {
        $inserted = wp_insert_term( 'Offers', 'product_cat', [
            'slug'        => 'offers',
            'description' => 'Curated promotional offers and merchandising collections.',
        ] );
        if ( is_wp_error( $inserted ) ) {
            $existing_id = $inserted->get_error_data( 'term_exists' );
            $offers_id   = $existing_id ? (int) $existing_id : 0;
        } else {
            $offers_id = (int) $inserted['term_id'];
        }
    } else {
        $offers_id = (int) $offers_term->term_id;
    }

    if ( ! $offers_id ) {
        return 0;
    }

    if ( $force || ! get_option( 'essenza_offers_terms_seeded_v1' ) ) {
        foreach ( essenza_core_offer_definitions() as $slug => $label ) {
            $child = get_term_by( 'slug', $slug, 'product_cat' );
            if ( ! $child || is_wp_error( $child ) ) {
                wp_insert_term( $label, 'product_cat', [
                    'slug'   => $slug,
                    'parent' => $offers_id,
                ] );
            } elseif ( (int) $child->parent !== $offers_id ) {
                wp_update_term( (int) $child->term_id, 'product_cat', [
                    'parent' => $offers_id,
                ] );
            }
        }
        update_option( 'essenza_offers_terms_seeded_v1', '1', false );
    }

    return $offers_id;
}
add_action( 'init', 'essenza_ensure_offers_taxonomy_tree', 25 );

/**
 * Return all merchandising offer child terms under `Offers`, core terms first, then custom terms.
 *
 * @return WP_Term[]
 */
function essenza_get_offer_terms(): array {
    $offers_id = essenza_ensure_offers_taxonomy_tree();
    if ( ! $offers_id ) {
        return [];
    }

    $terms = get_terms( [
        'taxonomy'   => 'product_cat',
        'parent'     => $offers_id,
        'hide_empty' => false,
    ] );

    if ( is_wp_error( $terms ) || empty( $terms ) ) {
        return [];
    }

    $core_order = array_keys( essenza_core_offer_definitions() );
    $core_map   = [];
    $custom     = [];

    foreach ( $terms as $term ) {
        if ( in_array( $term->slug, $core_order, true ) ) {
            $core_map[ $term->slug ] = $term;
        } else {
            $custom[] = $term;
        }
    }

    usort( $custom, static function ( $a, $b ) {
        return strcasecmp( $a->name, $b->name );
    } );

    $ordered = [];
    foreach ( $core_order as $slug ) {
        if ( isset( $core_map[ $slug ] ) ) {
            $ordered[] = $core_map[ $slug ];
        }
    }

    return array_merge( $ordered, $custom );
}

/**
 * Build category links for an offer mega-menu column (shows categories, not individual products).
 */
function essenza_get_offer_column_items( string $offer_slug, bool $include_in_house = false, int $limit = 8 ): array {
    $items       = [];
    $offer_term  = get_term_by( 'slug', $offer_slug, 'product_cat' );
    $offers_root = get_term_by( 'slug', 'offers', 'product_cat' );
    $offers_id   = ( $offers_root && ! is_wp_error( $offers_root ) ) ? (int) $offers_root->term_id : 0;

    $exclude_ids = [];
    foreach ( essenza_get_offer_terms() as $ot ) {
        $exclude_ids[] = (int) $ot->term_id;
    }
    if ( $offers_id ) {
        $exclude_ids[] = $offers_id;
    }
    $uncat = get_term_by( 'slug', 'uncategorized', 'product_cat' );
    if ( $uncat && ! is_wp_error( $uncat ) ) {
        $exclude_ids[] = (int) $uncat->term_id;
    }

    $product_ids = get_posts( [
        'post_type'      => 'product',
        'post_status'    => 'publish',
        'posts_per_page' => 50,
        'orderby'        => 'date',
        'order'          => 'DESC',
        'fields'         => 'ids',
        'tax_query'      => [
            [
                'taxonomy' => 'product_cat',
                'field'    => 'slug',
                'terms'    => $offer_slug,
            ],
        ],
    ] );

    if ( $include_in_house ) {
        $in_house_ids = get_posts( [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => 50,
            'orderby'        => 'date',
            'order'          => 'DESC',
            'fields'         => 'ids',
            'post__not_in'   => $product_ids ?: [ 0 ],
            'meta_query'     => [
                [
                    'key'   => '_essenza_origin_type',
                    'value' => 'in_house',
                ],
            ],
        ] );
        $product_ids = array_merge( $product_ids, $in_house_ids );
    }

    if ( ! empty( $product_ids ) ) {
        $cat_terms = wp_get_object_terms( $product_ids, 'product_cat', [
            'orderby' => 'name',
            'order'   => 'ASC',
        ] );
        if ( ! is_wp_error( $cat_terms ) && ! empty( $cat_terms ) ) {
            $seen_cats = [];
            foreach ( $cat_terms as $cat ) {
                $tid = (int) $cat->term_id;
                if ( in_array( $tid, $exclude_ids, true ) || isset( $seen_cats[ $tid ] ) ) {
                    continue;
                }
                $term_link = get_term_link( $cat );
                if ( is_wp_error( $term_link ) ) {
                    continue;
                }
                $seen_cats[ $tid ] = true;
                $items[]           = [
                    'label' => $cat->name,
                    'url'   => add_query_arg( 'offer', $offer_slug, $term_link ),
                ];
                if ( count( $items ) >= $limit ) {
                    break;
                }
            }
        }
    }

    return [
        'term'  => ( $offer_term && ! is_wp_error( $offer_term ) ) ? $offer_term : null,
        'url'   => essenza_product_cat_url( $offer_slug ),
        'items' => $items,
    ];
}

/**
 * Filter WooCommerce category archives when `?offer=<slug>` is present in the URL.
 */
function essenza_filter_archive_by_offer_param( $q ): void {
    if ( is_admin() || empty( $_GET['offer'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        return;
    }
    $offer_slug = sanitize_title( wp_unslash( $_GET['offer'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
    if ( ! $offer_slug ) {
        return;
    }

    if ( 'in-stock-now' === $offer_slug ) {
        $in_stock_ids = get_posts( [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'tax_query'      => [
                [
                    'taxonomy' => 'product_cat',
                    'field'    => 'slug',
                    'terms'    => 'in-stock-now',
                ],
            ],
        ] );
        $in_house_ids = get_posts( [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
            'meta_query'     => [
                [
                    'key'   => '_essenza_origin_type',
                    'value' => 'in_house',
                ],
            ],
        ] );
        $merged_ids = array_values( array_unique( array_merge( $in_stock_ids, $in_house_ids ) ) );
        $q->set( 'post__in', ! empty( $merged_ids ) ? $merged_ids : [ 0 ] );
        return;
    }

    $tax_query   = (array) $q->get( 'tax_query' );
    $tax_query[] = [
        'taxonomy' => 'product_cat',
        'field'    => 'slug',
        'terms'    => $offer_slug,
    ];
    $q->set( 'tax_query', $tax_query );
}
add_action( 'woocommerce_product_query', 'essenza_filter_archive_by_offer_param' );

/**
 * Build the 5-Column OFFERS Mega-Menu Data Structure for header.php.
 */
function essenza_get_offers_menu_columns(): array {
    $offers_id    = essenza_ensure_offers_taxonomy_tree();
    $core_defs    = essenza_core_offer_definitions();
    $core_slugs   = array_keys( $core_defs );
    $all_terms    = essenza_get_offer_terms();
    $custom_terms = array_values( array_filter( $all_terms, static function ( $t ) use ( $core_slugs ) {
        return ! in_array( $t->slug, $core_slugs, true );
    } ) );

    return [
        [
            'slug'     => 'sale',
            'label'    => 'SALE',
            'view_all' => 'View All Sale →',
            'data'     => essenza_get_offer_column_items( 'sale', false, 6 ),
            'custom'   => [],
        ],
        [
            'slug'     => 'clearance',
            'label'    => 'CLEARANCE',
            'view_all' => 'View All Clearance →',
            'data'     => essenza_get_offer_column_items( 'clearance', false, 6 ),
            'custom'   => [],
        ],
        [
            'slug'     => 'in-stock-now',
            'label'    => 'IN STOCK NOW',
            'view_all' => 'View All In Stock →',
            'data'     => essenza_get_offer_column_items( 'in-stock-now', true, 6 ),
            'custom'   => [],
        ],
        [
            'slug'     => 'new-arrivals',
            'label'    => 'NEW ARRIVALS',
            'view_all' => 'View All New Arrivals →',
            'data'     => essenza_get_offer_column_items( 'new-arrivals', false, 6 ),
            'custom'   => [],
        ],
        [
            'slug'      => 'christmas',
            'label'     => 'CHRISTMAS',
            'view_all'  => 'View All Christmas →',
            'data'      => essenza_get_offer_column_items( 'christmas', false, 4 ),
            'custom'    => $custom_terms,
            'offers_id' => $offers_id,
        ],
    ];
}
