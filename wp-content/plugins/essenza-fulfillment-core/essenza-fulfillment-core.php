<?php
/**
 * Plugin Name: Essenza Furniture - Multi-Origin Fulfillment Core
 * Plugin URI: https://www.essenzafurniture.com.au
 * Description: Enterprise fulfillment engine for Essenza Furniture: Multi-origin product schema, dynamic cart package splitting, line-item tracking, and custom order lifecycles.
 * Version: 1.0.0
 * Author: Senior Solutions Architect & Lead Developer
 * Text Domain: essenza-fulfillment
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class Essenza_Fulfillment_Core {

    const ORIGIN_WAREHOUSE         = 'warehouse';
    const ORIGIN_EXTERNAL_SUPPLIER = 'external_supplier';
    const ORIGIN_OVERSEAS_IMPORT   = 'overseas_import';

    // Aliases for backward compatibility
    const ORIGIN_LOCAL             = 'external_supplier';
    const ORIGIN_IMPORT            = 'overseas_import';

    public static function init() {
        // 0. Disable WooCommerce Coming Soon mode permanently
        add_filter( 'pre_option_woocommerce_coming_soon', static fn() => 'no', 1 );
        add_filter( 'pre_option_woocommerce_store_pages_only', static fn() => 'no', 1 );
        add_filter( 'woocommerce_coming_soon_exclude', '__return_true', 999 );

        // 1. Product Schema & Admin UI
        add_action( 'woocommerce_product_options_general_product_data', [ __CLASS__, 'render_product_admin_fields' ] );
        add_action( 'woocommerce_process_product_meta', [ __CLASS__, 'save_product_admin_fields' ] );

        // 2. Frontend Customer Transparency (PDP, Cart, Checkout)
        add_action( 'woocommerce_single_product_summary', [ __CLASS__, 'render_pdp_lead_time_notice' ], 25 );
        add_filter( 'woocommerce_get_item_data', [ __CLASS__, 'display_lead_time_in_cart' ], 10, 2 );

        // 3. Multi-Origin Package Splitting Engine
        add_filter( 'woocommerce_cart_shipping_packages', [ __CLASS__, 'split_packages_by_origin' ] );
        add_filter( 'woocommerce_shipping_package_name', [ __CLASS__, 'format_package_names' ], 10, 3 );

        // 4. Line-Item Order Meta & Badges
        add_action( 'woocommerce_checkout_create_order_line_item', [ __CLASS__, 'save_line_item_origin_meta' ], 10, 4 );
        add_action( 'woocommerce_after_order_itemmeta', [ __CLASS__, 'render_admin_order_item_badge' ], 10, 3 );

        // 5. Custom Order Statuses
        add_action( 'init', [ __CLASS__, 'register_custom_order_statuses' ] );
        add_filter( 'wc_order_statuses', [ __CLASS__, 'add_custom_order_statuses_to_select' ] );

        // 6. Line-Item Shipment Tracking Meta Box in Admin
        add_action( 'add_meta_boxes', [ __CLASS__, 'add_shipment_manager_meta_box' ] );
        add_action( 'woocommerce_process_shop_order_meta', [ __CLASS__, 'save_shipment_manager_data' ] );

        // 7. Customer Front-End Order Tracking Milestone Card
        add_action( 'woocommerce_order_details_after_order_table', [ __CLASS__, 'render_customer_order_shipments_tracker' ] );

        // 8. Public Order Tracking Shortcode & Page Provisioning
        add_shortcode( 'essenza_track_order', [ __CLASS__, 'render_public_order_tracker_shortcode' ] );
        add_action( 'init', [ __CLASS__, 'provision_track_order_page' ] );

        // 9. Passwordless Magic Link Authentication Bridge
        add_action( 'init', [ __CLASS__, 'handle_magic_auth_login' ] );
        add_action( 'woocommerce_login_form_end', [ __CLASS__, 'render_magic_link_request_ui' ] );
        add_action( 'template_redirect', [ __CLASS__, 'process_magic_link_request' ] );

        // 10. Master Australian Tax Invoice (GST 10%) Generator
        add_action( 'template_redirect', [ __CLASS__, 'handle_tax_invoice_download' ] );
        add_filter( 'woocommerce_my_account_my_orders_actions', [ __CLASS__, 'add_tax_invoice_order_action' ], 10, 2 );
        add_action( 'woocommerce_order_details_after_order_table', [ __CLASS__, 'render_invoice_download_button' ], 20 );

        // 11. Auto-configure Default Flat Rate Shipping & Test Gateway on Activation
        register_activation_hook( __FILE__, [ __CLASS__, 'on_activation' ] );

        // 12. Register Production-Ready Essenza Stripe Gateway
        add_filter( 'woocommerce_payment_gateways', [ __CLASS__, 'register_stripe_gateway' ] );

        // 13. SMTP Mail Compatibility & Non-Fatal Failure Resilience
        add_action( 'phpmailer_init', [ __CLASS__, 'configure_smtp_mailer' ] );
        add_filter( 'wp_mail_from', [ __CLASS__, 'filter_mail_from' ] );
        add_filter( 'wp_mail_from_name', [ __CLASS__, 'filter_mail_from_name' ] );
        add_action( 'wp_mail_failed', [ __CLASS__, 'log_mail_failure' ] );
    }

    /**
     * Configure PHPMailer for SMTP when ESSENZA_SMTP_HOST is defined
     */
    public static function configure_smtp_mailer( $phpmailer ) {
        if ( defined( 'ESSENZA_SMTP_FROM' ) && is_email( ESSENZA_SMTP_FROM ) ) {
            $from_name = defined( 'ESSENZA_SMTP_FROM_NAME' ) && ESSENZA_SMTP_FROM_NAME ? ESSENZA_SMTP_FROM_NAME : 'Essenza Furniture';
            $phpmailer->setFrom( ESSENZA_SMTP_FROM, $from_name, false );
        }

        if ( ! defined( 'ESSENZA_SMTP_HOST' ) || '' === ESSENZA_SMTP_HOST ) {
            return;
        }

        $phpmailer->isSMTP();
        $phpmailer->Host     = ESSENZA_SMTP_HOST;
        $phpmailer->Port     = defined( 'ESSENZA_SMTP_PORT' ) ? (int) ESSENZA_SMTP_PORT : 587;
        $phpmailer->Timeout  = 10;

        $user = defined( 'ESSENZA_SMTP_USER' ) ? ESSENZA_SMTP_USER : '';
        $pass = defined( 'ESSENZA_SMTP_PASS' ) ? ESSENZA_SMTP_PASS : '';
        if ( '' !== $user && '' !== $pass ) {
            $phpmailer->SMTPAuth = true;
            $phpmailer->Username = $user;
            $phpmailer->Password = $pass;
        } else {
            $phpmailer->SMTPAuth = false;
        }

        $secure = defined( 'ESSENZA_SMTP_SECURE' ) ? strtolower( (string) ESSENZA_SMTP_SECURE ) : '';
        if ( in_array( $secure, [ 'tls', 'ssl' ], true ) ) {
            $phpmailer->SMTPSecure  = $secure;
            $phpmailer->SMTPAutoTLS = true;
        } else {
            $phpmailer->SMTPSecure  = '';
            $phpmailer->SMTPAutoTLS = false;
        }
    }

    /**
     * Default From Address
     */
    public static function filter_mail_from( $email ) {
        if ( defined( 'ESSENZA_SMTP_FROM' ) && is_email( ESSENZA_SMTP_FROM ) ) {
            return ESSENZA_SMTP_FROM;
        }
        return $email;
    }

    /**
     * Default From Name
     */
    public static function filter_mail_from_name( $name ) {
        if ( defined( 'ESSENZA_SMTP_FROM_NAME' ) && '' !== ESSENZA_SMTP_FROM_NAME ) {
            return ESSENZA_SMTP_FROM_NAME;
        }
        return $name;
    }

    /**
     * Log mail delivery failures without breaking order status transitions
     */
    public static function log_mail_failure( $wp_error ) {
        if ( is_wp_error( $wp_error ) && function_exists( 'wc_get_logger' ) ) {
            wc_get_logger()->warning(
                'Mail delivery failed: ' . $wp_error->get_error_message(),
                [ 'source' => 'essenza-mail' ]
            );
        }
    }

    /**
     * Register Custom Essenza Stripe Payment Gateway
     */
    public static function register_stripe_gateway( $gateways ) {
        if ( class_exists( 'WC_Payment_Gateway' ) ) {
            require_once dirname( __FILE__ ) . '/includes/class-wc-gateway-essenza-stripe.php';
            $gateways[] = 'WC_Gateway_Essenza_Stripe';
        }
        return $gateways;
    }

    /**
     * Normalize origin keys
     */
    public static function normalize_origin( $origin ) {
        return match ( $origin ) {
            'in_house', 'warehouse', 'own_warehouse'             => self::ORIGIN_WAREHOUSE,
            'local_supplier', 'external_supplier', 'artisan'     => self::ORIGIN_EXTERNAL_SUPPLIER,
            'overseas_import', 'import', 'china', 'custom_import'=> self::ORIGIN_OVERSEAS_IMPORT,
            default                                              => self::ORIGIN_WAREHOUSE,
        };
    }

    /**
     * Sourcing Origin Metadata & Labels
     */
    public static function get_origin_info( $origin ) {
        $origin = self::normalize_origin( $origin );
        return match ( $origin ) {
            self::ORIGIN_OVERSEAS_IMPORT => [
                'key'          => self::ORIGIN_OVERSEAS_IMPORT,
                'title'        => __( 'Custom Overseas Import (e.g. China / Italy)', 'essenza-fulfillment' ),
                'short_title'  => __( 'Custom Overseas Import', 'essenza-fulfillment' ),
                'package_name' => __( 'Package 3: Overseas Freight & Customs', 'essenza-fulfillment' ),
                'lead_time'    => __( 'Estimated 50–75 Days / 8–10 Weeks (Sea Freight & Customs)', 'essenza-fulfillment' ),
                'badge'        => '🟡 ' . __( 'Custom Overseas Import (50–75 Days)', 'essenza-fulfillment' ),
                'icon'         => '🚢',
                'color'        => '#92400e',
                'bg'           => '#fffbeb',
                'border'       => '#fde68a',
            ],
            self::ORIGIN_EXTERNAL_SUPPLIER => [
                'key'          => self::ORIGIN_EXTERNAL_SUPPLIER,
                'title'        => __( 'Australian Artisan / Supplier Order', 'essenza-fulfillment' ),
                'short_title'  => __( 'Australian Artisan Order', 'essenza-fulfillment' ),
                'package_name' => __( 'Package 2: Domestic Supplier Sourcing', 'essenza-fulfillment' ),
                'lead_time'    => __( 'Dispatches in 2–3 Weeks (Made to Order)', 'essenza-fulfillment' ),
                'badge'        => '🔵 ' . __( 'Domestic Supplier Sourcing (2–3 Weeks)', 'essenza-fulfillment' ),
                'icon'         => '🔨',
                'color'        => '#0369a1',
                'bg'           => '#f0f9ff',
                'border'       => '#bae6fd',
            ],
            default => [
                'key'          => self::ORIGIN_WAREHOUSE,
                'title'        => __( 'In-House Sydney Warehouse', 'essenza-fulfillment' ),
                'short_title'  => __( 'In-House Warehouse', 'essenza-fulfillment' ),
                'package_name' => __( 'Package 1: Express Warehouse Fulfillment', 'essenza-fulfillment' ),
                'lead_time'    => __( 'Immediate Dispatch in 1–3 Business Days (24–48h)', 'essenza-fulfillment' ),
                'badge'        => '🟢 ' . __( 'In Stock — Sydney Warehouse (1–3 Days)', 'essenza-fulfillment' ),
                'icon'         => '⚡',
                'color'        => '#166534',
                'bg'           => '#f0fdf4',
                'border'       => '#bbf7d0',
            ],
        };
    }

    /**
     * Sourcing Origin Dropdown Options for Admin
     */
    public static function get_origin_labels() {
        return [
            self::ORIGIN_WAREHOUSE         => __( 'In-House Sydney Warehouse (Immediate dispatch: 1–3 business days)', 'essenza-fulfillment' ),
            self::ORIGIN_EXTERNAL_SUPPLIER => __( 'Australian Artisan / Supplier Order (Dispatches in 2–3 weeks)', 'essenza-fulfillment' ),
            self::ORIGIN_OVERSEAS_IMPORT   => __( 'Custom Overseas Import (e.g. China / Italy - Sea freight: 50–75 days)', 'essenza-fulfillment' ),
        ];
    }

    /**
     * 6-Stage Item Lifecycle Statuses
     */
    public static function get_item_statuses() {
        return [
            'in_stock'              => [
                'label' => __( 'In Stock / Allocated', 'essenza-fulfillment' ),
                'icon'  => '📦',
                'step'  => 1,
                'color' => '#166534',
                'bg'    => '#dcfce7',
            ],
            'supplier_ordered'      => [
                'label' => __( 'Supplier Ordered / Being Sourced', 'essenza-fulfillment' ),
                'icon'  => '📋',
                'step'  => 2,
                'color' => '#6b21a8',
                'bg'    => '#f3e8ff',
            ],
            'awaiting_import'       => [
                'label' => __( 'Awaiting Import / Customs Clearance', 'essenza-fulfillment' ),
                'icon'  => '🛃',
                'step'  => 3,
                'color' => '#92400e',
                'bg'    => '#fef3c7',
            ],
            'in_transit'            => [
                'label' => __( 'In Transit (Sea / Road Logistics)', 'essenza-fulfillment' ),
                'icon'  => '🚢',
                'step'  => 4,
                'color' => '#0369a1',
                'bg'    => '#e0f2fe',
            ],
            'ready_for_white_glove' => [
                'label' => __( 'Ready for White-Glove Dispatch', 'essenza-fulfillment' ),
                'icon'  => '🚚',
                'step'  => 5,
                'color' => '#c2410c',
                'bg'    => '#ffedd5',
            ],
            'delivered'             => [
                'label' => __( 'Delivered & Placed', 'essenza-fulfillment' ),
                'icon'  => '✅',
                'step'  => 6,
                'color' => '#15803d',
                'bg'    => '#bbf7d0',
            ],
        ];
    }

    /**
     * Render Product Schema Fields in Admin
     */
    public static function render_product_admin_fields() {
        echo '<div class="options_group essenza-sourcing-panel" style="background:#f8fafc;padding:12px;border-left:4px solid #0284c7;margin:10px 0;">';
        echo '<h4 style="margin:0 0 10px 0;color:#0f172a;font-weight:600;">🛋️ ' . esc_html__( 'Essenza Sourcing & Fulfillment Engine', 'essenza-fulfillment' ) . '</h4>';

        woocommerce_wp_select( [
            'id'      => '_essenza_origin_type',
            'label'   => __( 'Fulfillment Origin', 'essenza-fulfillment' ),
            'options' => self::get_origin_labels(),
        ] );

        woocommerce_wp_text_input( [
            'id'          => '_essenza_lead_time_label',
            'label'       => __( 'Lead Time Notice', 'essenza-fulfillment' ),
            'placeholder' => __( 'e.g. In Stock: 1-3 Business Days or Estimated 8-10 Weeks', 'essenza-fulfillment' ),
            'desc_tip'    => true,
            'description' => __( 'Custom message displayed on product page and checkout.', 'essenza-fulfillment' ),
        ] );

        woocommerce_wp_text_input( [
            'id'          => '_essenza_lead_time_min_days',
            'label'       => __( 'Min Lead Days', 'essenza-fulfillment' ),
            'type'        => 'number',
            'custom_attributes' => [ 'step' => '1', 'min' => '0' ],
        ] );

        woocommerce_wp_text_input( [
            'id'          => '_essenza_lead_time_max_days',
            'label'       => __( 'Max Lead Days', 'essenza-fulfillment' ),
            'type'        => 'number',
            'custom_attributes' => [ 'step' => '1', 'min' => '0' ],
        ] );

        woocommerce_wp_select( [
            'id'      => '_essenza_freight_tier',
            'label'   => __( 'Freight / Logistics Tier', 'essenza-fulfillment' ),
            'options' => [
                'standard_parcel'  => __( 'Standard Carton / Courier (AusPost / StarTrack)', 'essenza-fulfillment' ),
                'bulky_furniture'  => __( 'Bulky Freight / Tail-Lift (Allied / Hunter Express)', 'essenza-fulfillment' ),
                'white_glove'      => __( 'Fragile / Two-Person White Glove Transport', 'essenza-fulfillment' ),
            ],
        ] );

        echo '</div>';
    }

    /**
     * Save Product Schema Meta
     */
    public static function save_product_admin_fields( $post_id ) {
        $keys = [
            '_essenza_origin_source',
            '_essenza_origin_type',
            '_essenza_lead_time_label',
            '_essenza_lead_time_min_days',
            '_essenza_lead_time_max_days',
            '_essenza_freight_tier',
        ];

        if ( isset( $_POST['_essenza_origin_source'] ) ) {
            $origin = self::normalize_origin( sanitize_text_field( wp_unslash( $_POST['_essenza_origin_source'] ) ) );
            update_post_meta( $post_id, '_essenza_origin_source', $origin );
            update_post_meta( $post_id, '_essenza_origin_type', $origin );
        } elseif ( isset( $_POST['_essenza_origin_type'] ) ) {
            $origin = self::normalize_origin( sanitize_text_field( wp_unslash( $_POST['_essenza_origin_type'] ) ) );
            update_post_meta( $post_id, '_essenza_origin_source', $origin );
            update_post_meta( $post_id, '_essenza_origin_type', $origin );
        }

        foreach ( [ '_essenza_lead_time_label', '_essenza_lead_time_min_days', '_essenza_lead_time_max_days', '_essenza_freight_tier' ] as $key ) {
            if ( isset( $_POST[ $key ] ) ) {
                update_post_meta( $post_id, $key, sanitize_text_field( wp_unslash( $_POST[ $key ] ) ) );
            }
        }
    }

    /**
     * Render PDP Lead Time Notice Badge
     */
    public static function render_pdp_lead_time_notice() {
        global $product;
        if ( ! $product ) return;

        $product_id = $product->get_id();
        $origin_raw = get_post_meta( $product_id, '_essenza_origin_source', true ) ?: get_post_meta( $product_id, '_essenza_origin_type', true );
        $origin_info = self::get_origin_info( $origin_raw );
        $custom_label = get_post_meta( $product_id, '_essenza_lead_time_label', true );
        $label = ! empty( $custom_label ) ? $custom_label : $origin_info['lead_time'];

        echo '<div class="essenza-delivery-badge origin-' . esc_attr( $origin_info['key'] ) . '" style="margin:18px 0;padding:14px 18px;border-radius:8px;background:' . esc_attr( $origin_info['bg'] ) . ';color:' . esc_attr( $origin_info['color'] ) . ';border:1px solid ' . esc_attr( $origin_info['border'] ) . ';font-size:14px;display:flex;align-items:center;gap:14px;box-shadow:0 1px 4px rgba(0,0,0,0.04);">';
        echo '<span style="font-size:24px;line-height:1;">' . esc_html( $origin_info['icon'] ) . '</span>';
        echo '<div>';
        echo '<strong style="display:block;margin-bottom:2px;font-size:12px;letter-spacing:0.05em;text-transform:uppercase;">' . esc_html( $origin_info['title'] ) . '</strong>';
        echo '<span style="font-weight:500;">' . esc_html( $label ) . '</span>';
        echo '</div>';
        echo '</div>';
    }

    /**
     * Show Lead Time inside Cart & Checkout item meta
     */
    public static function display_lead_time_in_cart( $item_data, $cart_item ) {
        $product_id  = $cart_item['product_id'];
        $origin_raw  = get_post_meta( $product_id, '_essenza_origin_source', true ) ?: get_post_meta( $product_id, '_essenza_origin_type', true );
        $origin_info = self::get_origin_info( $origin_raw );
        $custom_label= get_post_meta( $product_id, '_essenza_lead_time_label', true );
        $label       = ! empty( $custom_label ) ? $custom_label : $origin_info['lead_time'];

        $item_data[] = [
            'key'   => __( 'Fulfillment Origin', 'essenza-fulfillment' ),
            'value' => $origin_info['title'],
        ];

        $item_data[] = [
            'key'   => __( 'Dispatch Timeline', 'essenza-fulfillment' ),
            'value' => $label,
        ];

        return $item_data;
    }

    /**
     * Core Multi-Origin Package Splitting Filter Hook
     */
    public static function split_packages_by_origin( $packages ) {
        if ( ! WC()->cart || WC()->cart->is_empty() ) {
            return $packages;
        }

        $split_items = [
            self::ORIGIN_WAREHOUSE         => [],
            self::ORIGIN_EXTERNAL_SUPPLIER => [],
            self::ORIGIN_OVERSEAS_IMPORT   => [],
        ];

        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            $product_id = $cart_item['product_id'];
            $origin_raw = get_post_meta( $product_id, '_essenza_origin_source', true ) ?: get_post_meta( $product_id, '_essenza_origin_type', true );
            $origin     = self::normalize_origin( $origin_raw );

            $split_items[ $origin ][ $cart_item_key ] = $cart_item;
        }

        $new_packages = [];
        $destination  = [
            'country'   => WC()->customer ? WC()->customer->get_shipping_country() : 'AU',
            'state'     => WC()->customer ? WC()->customer->get_shipping_state() : 'NSW',
            'postcode'  => WC()->customer ? WC()->customer->get_shipping_postcode() : '2000',
            'city'      => WC()->customer ? WC()->customer->get_shipping_city() : 'Sydney',
            'address'   => WC()->customer ? WC()->customer->get_shipping_address() : '',
            'address_2' => WC()->customer ? WC()->customer->get_shipping_address_2() : '',
        ];

        foreach ( $split_items as $origin_key => $items ) {
            if ( ! empty( $items ) ) {
                $new_packages[] = [
                    'contents'        => $items,
                    'contents_cost'   => array_sum( wp_list_pluck( $items, 'line_total' ) ),
                    'applied_coupons' => WC()->cart->get_applied_coupons(),
                    'user'            => [ 'ID' => get_current_user_id() ],
                    'destination'     => $destination,
                    'origin_key'      => $origin_key,
                ];
            }
        }

        return ! empty( $new_packages ) ? $new_packages : $packages;
    }

    /**
     * Custom Package Names Rendered at Checkout
     */
    public static function format_package_names( $name, $i, $package ) {
        if ( isset( $package['origin_key'] ) ) {
            $origin_info = self::get_origin_info( $package['origin_key'] );
            return $origin_info['package_name'];
        }
        return $name;
    }

    /**
     * Save Line-Item Origin into Order Metadata
     */
    public static function save_line_item_origin_meta( $item, $cart_item_key, $values, $order ) {
        $product_id  = $values['product_id'];
        $origin_raw  = get_post_meta( $product_id, '_essenza_origin_source', true ) ?: get_post_meta( $product_id, '_essenza_origin_type', true );
        $origin      = self::normalize_origin( $origin_raw );
        $origin_info = self::get_origin_info( $origin );
        $custom_label= get_post_meta( $product_id, '_essenza_lead_time_label', true );
        $label       = ! empty( $custom_label ) ? $custom_label : $origin_info['lead_time'];

        $initial_status = match ( $origin ) {
            self::ORIGIN_OVERSEAS_IMPORT   => 'awaiting_import',
            self::ORIGIN_EXTERNAL_SUPPLIER => 'supplier_ordered',
            default                        => 'in_stock',
        };

        $item->add_meta_data( '_fulfillment_origin', $origin, true );
        $item->add_meta_data( '_essenza_origin_source', $origin, true );
        $item->add_meta_data( '_fulfillment_status', $initial_status, true );
        $item->add_meta_data( 'Dispatch Origin', $origin_info['title'], true );
        $item->add_meta_data( 'Estimated Timeline', $label, true );
    }

    /**
     * Render Badges in WooCommerce Admin Order Details
     */
    public static function render_admin_order_item_badge( $item_id, $item, $product ) {
        if ( ! is_a( $item, 'WC_Order_Item_Product' ) ) {
            return;
        }

        $origin_raw = $item->get_meta( '_fulfillment_origin' ) ?: $item->get_meta( '_essenza_origin_source' );
        if ( empty( $origin_raw ) && $product ) {
            $origin_raw = get_post_meta( $product->get_id(), '_essenza_origin_source', true ) ?: get_post_meta( $product->get_id(), '_essenza_origin_type', true );
        }
        $origin_info = self::get_origin_info( $origin_raw );

        echo '<div style="margin-top:6px;display:inline-block;padding:3px 8px;border-radius:4px;font-size:11px;font-weight:600;background:' . esc_attr( $origin_info['bg'] ) . ';color:' . esc_attr( $origin_info['color'] ) . ';border:1px solid ' . esc_attr( $origin_info['border'] ) . ';">';
        echo esc_html( $origin_info['badge'] );
        echo '</div>';
    }

    /**
     * Register Custom Order Statuses
     */
    public static function register_custom_order_statuses() {
        register_post_status( 'wc-partially-shipped', [
            'label'                     => _x( 'Partially Shipped', 'Order status', 'essenza-fulfillment' ),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop( 'Partially Shipped <span class="count">(%s)</span>', 'Partially Shipped <span class="count">(%s)</span>', 'essenza-fulfillment' ),
        ] );

        register_post_status( 'wc-supplier-ordered', [
            'label'                     => _x( 'Supplier Ordered', 'Order status', 'essenza-fulfillment' ),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop( 'Supplier Ordered <span class="count">(%s)</span>', 'Supplier Ordered <span class="count">(%s)</span>', 'essenza-fulfillment' ),
        ] );

        register_post_status( 'wc-container-transit', [
            'label'                     => _x( 'Container In Transit', 'Order status', 'essenza-fulfillment' ),
            'public'                    => true,
            'exclude_from_search'       => false,
            'show_in_admin_all_list'    => true,
            'show_in_admin_status_list' => true,
            'label_count'               => _n_noop( 'Container In Transit <span class="count">(%s)</span>', 'Container In Transit <span class="count">(%s)</span>', 'essenza-fulfillment' ),
        ] );
    }

    /**
     * Add Statuses to WooCommerce Status Dropdown
     */
    public static function add_custom_order_statuses_to_select( $order_statuses ) {
        $new_statuses = [];
        foreach ( $order_statuses as $key => $status ) {
            $new_statuses[ $key ] = $status;
            if ( 'wc-processing' === $key ) {
                $new_statuses['wc-supplier-ordered']   = _x( 'Supplier Ordered', 'Order status', 'essenza-fulfillment' );
                $new_statuses['wc-container-transit']  = _x( 'Container In Transit', 'Order status', 'essenza-fulfillment' );
                $new_statuses['wc-partially-shipped']  = _x( 'Partially Shipped', 'Order status', 'essenza-fulfillment' );
            }
        }
        return $new_statuses;
    }

    /**
     * Line-Item Shipment Manager Meta Box
     */
    public static function add_shipment_manager_meta_box() {
        $screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' ) && wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
            ? wc_get_page_screen_id( 'shop-order' )
            : 'shop_order';

        add_meta_box(
            'essenza_line_item_shipments',
            __( '📦 Essenza Line-Item Shipment Tracking & Dispatches', 'essenza-fulfillment' ),
            [ __CLASS__, 'render_shipment_meta_box' ],
            $screen,
            'normal',
            'high'
        );
    }

    /**
     * Render Shipment Meta Box Content
     */
    public static function render_shipment_meta_box( $post_or_order_object ) {
        $order = ( $post_or_order_object instanceof \WC_Order ) ? $post_or_order_object : wc_get_order( $post_or_order_object->ID );
        if ( ! $order ) return;

        $shipments = $order->get_meta( '_essenza_shipments' ) ?: [];
        $statuses  = self::get_item_statuses();

        echo '<div style="font-family:sans-serif;">';
        echo '<p style="color:#64748b;font-size:13px;margin-bottom:12px;">' . esc_html__( 'Manage independent line-item shipments without creating separate billable orders. The customer paid once under this master order.', 'essenza-fulfillment' ) . '</p>';

        echo '<table class="widefat fixed striped" style="margin-bottom:16px;">';
        echo '<thead><tr>';
        echo '<th style="width:26%;"><strong>' . esc_html__( 'Item', 'essenza-fulfillment' ) . '</strong></th>';
        echo '<th style="width:18%;"><strong>' . esc_html__( 'Sourcing Origin', 'essenza-fulfillment' ) . '</strong></th>';
        echo '<th style="width:24%;"><strong>' . esc_html__( 'Carrier & Tracking #', 'essenza-fulfillment' ) . '</strong></th>';
        echo '<th style="width:20%;"><strong>' . esc_html__( 'Fulfillment Status', 'essenza-fulfillment' ) . '</strong></th>';
        echo '<th style="width:12%;text-align:center;"><strong>' . esc_html__( 'Notify', 'essenza-fulfillment' ) . '</strong></th>';
        echo '</tr></thead><tbody>';

        foreach ( $order->get_items() as $item_id => $item ) {
            $origin_raw     = $item->get_meta( '_fulfillment_origin' ) ?: $item->get_meta( '_essenza_origin_source' );
            $origin_info    = self::get_origin_info( $origin_raw );
            $saved_tracking = $shipments[ $item_id ]['tracking'] ?? '';
            $saved_carrier  = $shipments[ $item_id ]['carrier'] ?? 'Australia Post';
            $saved_status   = $shipments[ $item_id ]['status'] ?? ( $origin_info['key'] === self::ORIGIN_OVERSEAS_IMPORT ? 'awaiting_import' : ( $origin_info['key'] === self::ORIGIN_EXTERNAL_SUPPLIER ? 'supplier_ordered' : 'in_stock' ) );

            echo '<tr>';
            echo '<td><strong>' . esc_html( $item->get_name() ) . '</strong> &times; ' . esc_html( $item->get_quantity() ) . '</td>';
            echo '<td><span style="display:inline-block;padding:2px 8px;border-radius:4px;font-size:11px;font-weight:600;background:' . esc_attr( $origin_info['bg'] ) . ';color:' . esc_attr( $origin_info['color'] ) . ';border:1px solid ' . esc_attr( $origin_info['border'] ) . ';">' . esc_html( $origin_info['badge'] ) . '</span></td>';
            echo '<td>';
            echo '<input type="text" name="essenza_carrier[' . esc_attr( $item_id ) . ']" value="' . esc_attr( $saved_carrier ) . '" placeholder="Carrier (e.g. AusPost / Allied)" style="width:48%;margin-right:2%;font-size:12px;">';
            echo '<input type="text" name="essenza_tracking[' . esc_attr( $item_id ) . ']" value="' . esc_attr( $saved_tracking ) . '" placeholder="Tracking #" style="width:48%;font-size:12px;">';
            echo '</td>';
            echo '<td>';
            echo '<select name="essenza_status[' . esc_attr( $item_id ) . ']" style="width:100%;font-size:12px;">';
            foreach ( $statuses as $st_key => $st_data ) {
                echo '<option value="' . esc_attr( $st_key ) . '" ' . selected( $saved_status, $st_key, false ) . '>' . esc_html( $st_data['icon'] . ' ' . $st_data['label'] ) . '</option>';
            }
            echo '</select>';
            echo '</td>';
            echo '<td style="text-align:center;">';
            echo '<label><input type="checkbox" name="essenza_notify_item[' . esc_attr( $item_id ) . ']" value="1"> <small>Email</small></label>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '<p style="text-align:right;"><small style="color:#64748b;">' . esc_html__( 'Check "Email" to dispatch an automated tracking notification to the customer when updating.', 'essenza-fulfillment' ) . '</small></p>';
        echo '</div>';
    }

    /**
     * Save Line-Item Shipment Data & Trigger Notifications
     */
    public static function save_shipment_manager_data( $order_id ) {
        $order = wc_get_order( $order_id );
        if ( ! $order ) return;

        if ( ! isset( $_POST['essenza_status'] ) || ! is_array( $_POST['essenza_status'] ) ) {
            return;
        }

        $shipments        = $order->get_meta( '_essenza_shipments' ) ?: [];
        $allowed_statuses = array_keys( self::get_item_statuses() );

        foreach ( $_POST['essenza_status'] as $item_id => $raw_status ) {
            $item_id     = absint( $item_id );
            $status      = sanitize_text_field( wp_unslash( $raw_status ) );
            if ( ! in_array( $status, $allowed_statuses, true ) ) {
                continue;
            }
            $carrier     = sanitize_text_field( wp_unslash( $_POST['essenza_carrier'][ $item_id ] ?? '' ) );
            $tracking    = sanitize_text_field( wp_unslash( $_POST['essenza_tracking'][ $item_id ] ?? '' ) );
            $prev_status = $shipments[ $item_id ]['status'] ?? '';

            $shipments[ $item_id ] = [
                'carrier'  => $carrier,
                'tracking' => $tracking,
                'status'   => $status,
                'updated'  => current_time( 'mysql' ),
            ];

            // Update item meta directly as well
            $order_item = $order->get_item( $item_id );
            if ( $order_item ) {
                $order_item->update_meta_data( '_fulfillment_status', $status );
                $order_item->update_meta_data( '_carrier_name', $carrier );
                $order_item->update_meta_data( '_tracking_number', $tracking );
                $order_item->save();
            }

            // Check if email dispatch requested
            if ( ! empty( $_POST['essenza_notify_item'][ $item_id ] ) || ( $prev_status !== $status && in_array( $status, [ 'in_transit', 'ready_for_white_glove', 'delivered' ], true ) ) ) {
                self::send_partial_shipment_notification_email( $order, $item_id, $status, $carrier, $tracking );
            }
        }

        $order->update_meta_data( '_essenza_shipments', $shipments );
        self::sync_master_order_status( $order, $shipments );
        $order->save();
    }

    /**
     * Synchronize master WooCommerce order status using consistent rules:
     * - 'completed' only when every line item is 'delivered'
     * - 'partially-shipped' when at least one item is dispatched/in-transit/delivered
     */
    public static function sync_master_order_status( $order, $shipments = null ) {
        if ( ! $order ) {
            return;
        }
        if ( null === $shipments ) {
            $shipments = $order->get_meta( '_essenza_shipments' ) ?: [];
        }

        $items            = $order->get_items();
        $total_items      = count( $items );
        $dispatched_count = 0;
        $delivered_count  = 0;

        foreach ( $items as $itm_id => $itm ) {
            $st = $shipments[ $itm_id ]['status'] ?? ( $itm->get_meta( '_fulfillment_status' ) ?: 'in_stock' );
            if ( in_array( $st, [ 'in_transit', 'ready_for_white_glove', 'delivered' ], true ) ) {
                $dispatched_count++;
            }
            if ( 'delivered' === $st ) {
                $delivered_count++;
            }
        }

        if ( $delivered_count === $total_items && $total_items > 0 ) {
            if ( $order->get_status() !== 'completed' ) {
                $order->set_status( 'completed', __( 'Automated: All items marked delivered.', 'essenza-fulfillment' ) );
            }
        } elseif ( $dispatched_count > 0 ) {
            if ( $order->get_status() !== 'partially-shipped' ) {
                $order->set_status( 'partially-shipped', __( 'Automated: Items dispatched. Order marked Partially Shipped.', 'essenza-fulfillment' ) );
            }
        } elseif ( 'partially-shipped' === $order->get_status() ) {
            $order->set_status( 'processing', __( 'Automated: No items currently dispatched. Order reverted to Processing.', 'essenza-fulfillment' ) );
        }
    }

    /**
     * Dispatch Customer Partial Shipment Notification Email
     */
    public static function send_partial_shipment_notification_email( $order, $item_id, $status, $carrier, $tracking ) {
        if ( ! $order ) return;

        $to_email = $order->get_billing_email();
        if ( empty( $to_email ) ) return;

        $item = $order->get_item( $item_id );
        if ( ! $item ) return;

        $statuses = self::get_item_statuses();
        $status_label = $statuses[ $status ]['label'] ?? ucfirst( str_replace( '_', ' ', $status ) );

        $subject = sprintf( __( 'Fulfillment Update: %s for Order #%s - Essenza Furniture', 'essenza-fulfillment' ), $item->get_name(), $order->get_id() );

        $track_url = home_url( '/track-order/?order_id=' . $order->get_id() . '&email=' . rawurlencode( $to_email ) );
        if ( ! empty( $tracking ) ) {
            if ( stripos( $carrier, 'auspost' ) !== false || stripos( $carrier, 'australia post' ) !== false ) {
                $carrier_url = 'https://auspost.com.au/mypost/track/#/details/' . rawurlencode( $tracking );
            } else {
                $carrier_url = $track_url;
            }
        } else {
            $carrier_url = $track_url;
        }

        $message = "Dear " . esc_html( $order->get_billing_first_name() ) . ",\n\n";
        $message .= "We are pleased to provide an update regarding your bespoke furniture commissions under Master Order #" . $order->get_id() . ".\n\n";
        $message .= "Item: " . $item->get_name() . " (Qty: " . $item->get_quantity() . ")\n";
        $message .= "Current Status: " . $status_label . "\n";
        if ( ! empty( $carrier ) ) {
            $message .= "Carrier: " . $carrier . "\n";
        }
        if ( ! empty( $tracking ) ) {
            $message .= "Tracking Number: " . $tracking . "\n";
            $message .= "Carrier Tracking Link: " . $carrier_url . "\n";
        }
        $message .= "\nYou can view your interactive shipment milestones and Australian Tax Invoice anytime here:\n" . $track_url . "\n\n";
        $message .= "Please note: Because your order features items from distinct sourcing origins, remaining items will dispatch independently according to their production timelines at no extra charge.\n\n";
        $message .= "Warm regards,\n";
        $message .= "Essenza Furniture Client Concierge\n";
        $message .= "ABN 84 629 104 293 | Sydney, Australia\n";

        return (bool) wp_mail( $to_email, $subject, $message, [ 'Content-Type: text/plain; charset=UTF-8' ] );
    }

    /**
     * Render Interactive 6-Stage Shipment Milestones Stepper
     */
    public static function render_milestones_stepper( $current_status, $origin_key ) {
        $statuses = self::get_item_statuses();
        $status_keys = array_keys( $statuses );
        $current_index = array_search( $current_status, $status_keys, true );
        if ( false === $current_index ) {
            $current_index = 0;
        }

        echo '<div class="essenza-stepper-wrap" style="margin:16px 0;width:100%;">';
        echo '<div class="essenza-stepper" style="display:flex;align-items:center;justify-content:space-between;position:relative;width:100%;">';
        
        // Progress connecting bar
        $progress_pct = count( $status_keys ) > 1 ? ( $current_index / ( count( $status_keys ) - 1 ) ) * 100 : 0;
        echo '<div style="position:absolute;top:15px;left:0;right:0;height:3px;background:#e2e8f0;z-index:1;"></div>';
        echo '<div style="position:absolute;top:15px;left:0;width:' . esc_attr( $progress_pct ) . '%;height:3px;background:#c5a059;z-index:2;transition:width 0.3s ease;"></div>';

        foreach ( $status_keys as $idx => $st_key ) {
            $is_completed = $idx < $current_index;
            $is_current   = $idx === $current_index;
            $st_info      = $statuses[ $st_key ];

            $dot_bg     = $is_completed ? '#c5a059' : ( $is_current ? '#1c1c1c' : '#ffffff' );
            $dot_border = $is_completed ? '#c5a059' : ( $is_current ? '#c5a059' : '#cbd5e1' );
            $dot_color  = $is_completed || $is_current ? '#ffffff' : '#94a3b8';
            $dot_label  = $is_completed ? '✓' : ( $idx + 1 );

            echo '<div style="display:flex;flex-direction:column;align-items:center;position:relative;z-index:3;width:16%;text-align:center;">';
            echo '<div style="width:30px;height:30px;border-radius:50%;background:' . esc_attr( $dot_bg ) . ';border:2px solid ' . esc_attr( $dot_border ) . ';color:' . esc_attr( $dot_color ) . ';display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:700;margin-bottom:6px;box-shadow:0 2px 4px rgba(0,0,0,0.06);">';
            echo esc_html( $dot_label );
            echo '</div>';
            echo '<span style="font-size:10px;font-weight:' . ( $is_current ? '700' : '500' ) . ';color:' . ( $is_current ? '#1c1c1c' : '#64748b' ) . ';line-height:1.2;text-transform:uppercase;letter-spacing:0.04em;">';
            echo esc_html( $st_info['label'] );
            echo '</span>';
            echo '</div>';
        }

        echo '</div>';
        echo '</div>';
    }

    /**
     * Render Luxury Front-End Shipment Tracking Card on Customer Order View
     */
    public static function render_customer_order_shipments_tracker( $order ) {
        if ( ! $order ) return;

        $shipments = $order->get_meta( '_essenza_shipments' ) ?: [];

        echo '<section class="essenza-customer-tracker" style="margin-top:40px;background:#FFFFFF;border:1px solid #E8E5DF;border-radius:12px;padding:32px;box-shadow:0 4px 20px rgba(0,0,0,0.04);">';
        echo '<div style="display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid #F0EDE8;padding-bottom:18px;margin-bottom:24px;flex-wrap:wrap;gap:12px;">';
        echo '<div>';
        echo '<h3 style="font-family:\'Cormorant Garamond\',Georgia,serif;font-size:26px;color:#1C1C1C;margin:0 0 4px 0;">📦 Multi-Origin Split Delivery & Tracking</h3>';
        echo '<p style="margin:0;font-size:13px;color:#6E6D6B;">Your order items are crafted and dispatched across distinct sourcing tiers at no extra recurring charge.</p>';
        echo '</div>';
        echo '<div style="background:#F9F8F6;border:1px solid #E8E5DF;padding:8px 16px;border-radius:6px;font-size:12px;font-weight:600;color:#1C1C1C;">';
        echo 'Master Order #' . esc_html( $order->get_id() ) . ' &bull; <span style="color:#166534;">Paid in Full ($' . number_format( floatval( $order->get_total() ), 2 ) . ' AUD)</span>';
        echo '</div>';
        echo '</div>';

        echo '<div style="display:flex;flex-direction:column;gap:24px;">';

        foreach ( $order->get_items() as $item_id => $item ) {
            $origin_raw   = $item->get_meta( '_fulfillment_origin' ) ?: $item->get_meta( '_essenza_origin_source' );
            $origin_info  = self::get_origin_info( $origin_raw );
            $shipment     = $shipments[ $item_id ] ?? [];

            $carrier  = $shipment['carrier'] ?? 'Australia Post';
            $tracking = $shipment['tracking'] ?? '';
            $status   = $shipment['status'] ?? ( $origin_info['key'] === self::ORIGIN_OVERSEAS_IMPORT ? 'awaiting_import' : ( $origin_info['key'] === self::ORIGIN_EXTERNAL_SUPPLIER ? 'supplier_ordered' : 'in_stock' ) );

            $statuses_data = self::get_item_statuses();
            $curr_st_data  = $statuses_data[ $status ] ?? [ 'label' => ucfirst( $status ), 'bg' => '#f1f5f9', 'color' => '#475569', 'icon' => '⏳' ];

            // Carrier Link formatting
            $tracking_html = '<span>' . esc_html( $carrier ) . '</span>';
            if ( ! empty( $tracking ) ) {
                $track_url = '#';
                if ( stripos( $carrier, 'auspost' ) !== false || stripos( $carrier, 'australia post' ) !== false ) {
                    $track_url = 'https://auspost.com.au/mypost/track/#/details/' . rawurlencode( $tracking );
                }
                $tracking_html .= ' &bull; <strong>Tracking:</strong> ';
                if ( $track_url !== '#' ) {
                    $tracking_html .= '<a href="' . esc_url( $track_url ) . '" target="_blank" rel="noopener noreferrer" style="color:#C5A059;text-decoration:underline;">' . esc_html( $tracking ) . '</a>';
                } else {
                    $tracking_html .= '<span style="font-family:monospace;color:#1C1C1C;">' . esc_html( $tracking ) . '</span>';
                }
            }

            echo '<div style="padding:22px;background:#F9F8F6;border:1px solid #E8E5DF;border-radius:10px;">';
            echo '<div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:14px;">';
            echo '<div>';
            echo '<div style="font-weight:700;font-size:16px;color:#1C1C1C;margin-bottom:4px;">' . esc_html( $item->get_name() ) . ' &times; ' . esc_html( $item->get_quantity() ) . '</div>';
            echo '<div style="font-size:12px;color:#6E6D6B;display:flex;align-items:center;gap:10px;">';
            echo '<span style="display:inline-block;padding:2px 8px;border-radius:4px;font-weight:600;background:' . esc_attr( $origin_info['bg'] ) . ';color:' . esc_attr( $origin_info['color'] ) . ';border:1px solid ' . esc_attr( $origin_info['border'] ) . ';">' . esc_html( $origin_info['badge'] ) . '</span> &bull; ';
            echo wp_kses_post( $tracking_html );
            echo '</div>';
            echo '</div>';

            echo '<div>';
            echo '<span style="display:inline-block;padding:6px 14px;border-radius:20px;font-size:12px;font-weight:600;background:' . esc_attr( $curr_st_data['bg'] ) . ';color:' . esc_attr( $curr_st_data['color'] ) . ';">' . esc_html( $curr_st_data['icon'] . ' ' . $curr_st_data['label'] ) . '</span>';
            echo '</div>';
            echo '</div>';

            // Render interactive 6-step progress milestone
            self::render_milestones_stepper( $status, $origin_info['key'] );

            echo '</div>';
        }

        echo '</div>';

        echo '<div style="margin-top:24px;padding-top:16px;border-top:1px solid #F0EDE8;font-size:12px;color:#9B9A97;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;">';
        echo '<span>All shipments protected under Essenza White-Glove Transit Insurance.</span>';
        echo '<span>Questions? Contact Concierge: <a href="mailto:concierge@essenzafurniture.com.au" style="color:#C5A059;">concierge@essenzafurniture.com.au</a></span>';
        echo '</div>';
        echo '</section>';
    }

    /**
     * Auto-provision public order tracking and Australian compliance & concierge pages
     */
    public static function provision_track_order_page() {
        $pages = [
            'track-order' => [
                'title'   => 'Track Your Commissions',
                'content' => '[essenza_track_order]',
            ],
            'shipping-policy' => [
                'title'   => 'Freight, White-Glove Delivery & Multi-Origin Sourcing',
                'content' => '<div class="compliance-article" style="line-height:1.8;color:#2C2C2C;max-width:880px;margin:0 auto;font-size:15px;"><p style="font-size:18px;color:#1C1C1C;font-family:\'Cormorant Garamond\',serif;line-height:1.6;margin-bottom:24px;">At Essenza Furniture, every architectural piece is handled with white-glove precision. Because our catalog embraces multi-origin sourcing across our Sydney Warehouse, local Australian master ateliers, and direct Italian sea imports, items in your order may dispatch in coordinated stages.</p><div style="background:#F9F8F6;border-left:3px solid #C5A059;padding:18px 22px;border-radius:4px;margin-bottom:30px;"><strong style="color:#1C1C1C;display:block;margin-bottom:4px;">Single Master Transaction Guarantee</strong><span>You are charged exactly once at checkout in Australian Dollars (AUD). There are zero recurring delivery fees or hidden surprise surcharges for split multi-origin dispatches.</span></div><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:26px;color:#1C1C1C;margin:32px 0 14px;">1. Multi-Origin Sourcing Lead Times</h2><ul style="margin-left:20px;margin-bottom:24px;"><li style="margin-bottom:10px;"><strong>Sydney Warehouse Stock (1–3 Business Days):</strong> In-stock pieces held in our Sydney depot dispatch within 24–48 hours via premium express furniture freight.</li><li style="margin-bottom:10px;"><strong>Australian Artisan Workshops (2–3 Weeks):</strong> Handcrafted by master timber and upholstery joiners in Melbourne and Sydney. Dispatches upon workshop inspection.</li><li style="margin-bottom:10px;"><strong>Direct Italian Imports (50–75 Days / 2–3 Months):</strong> Quarried stone and bespoke seating shipped via specialized temperature-controlled sea freight from Genoa/Naples to Port Botany or Melbourne.</li></ul><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:26px;color:#1C1C1C;margin:32px 0 14px;">2. White-Glove Two-Person Metro Service</h2><p style="margin-bottom:16px;">For metro areas (Sydney, Melbourne, Brisbane, Adelaide, Canberra, and Perth), orders over $2,500 AUD include our signature White-Glove delivery. A specialized two-person crew brings your furniture to your room of choice, assembles components, positions pieces to your specification, and removes all packaging materials for sustainable recycling.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:26px;color:#1C1C1C;margin:32px 0 14px;">3. Transit Insurance & Tracking</h2><p style="margin-bottom:24px;">Every consignment is covered by Essenza All-Risk Transit Insurance from the moment it leaves our workshop or container until placement in your home. You will receive dedicated tracking numbers and SMS notifications prior to delivery.</p><div style="margin-top:40px;padding-top:20px;border-top:1px solid #EDECE9;font-size:13px;color:#666;">Questions regarding your delivery schedule? Contact our client concierge at <a href="mailto:concierge@essenzafurniture.com.au" style="color:#C5A059;font-weight:600;">concierge@essenzafurniture.com.au</a>.</div></div>',
            ],
            'trade-program' => [
                'title'   => 'Architect, Interior Designer & Trade Program',
                'content' => '<div class="compliance-article" style="line-height:1.8;color:#2C2C2C;max-width:880px;margin:0 auto;font-size:15px;"><p style="font-size:18px;color:#1C1C1C;font-family:\'Cormorant Garamond\',serif;line-height:1.6;margin-bottom:24px;">The Essenza Trade Program partners with registered Australian architects, interior design studios, developers, and commercial specifiers to deliver bespoke architectural pieces tailored to your projects.</p><div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:32px;"><div><strong style="display:block;font-size:16px;color:#1C1C1C;margin-bottom:6px;">Bespoke Dimensioning</strong><span style="font-size:13px;color:#666;">Customize table lengths, stone edge profiles, and upholstery grading to match your architectural floorplans.</span></div><div><strong style="display:block;font-size:16px;color:#1C1C1C;margin-bottom:6px;">Material Finishes Kit</strong><span style="font-size:13px;color:#666;">Complimentary sample boxes including Tivoli travertine, Carrara marble, French oak finishes, and bouclé fabrics.</span></div></div><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:26px;color:#1C1C1C;margin:32px 0 14px;">Trade Benefits</h2><ul style="margin-left:20px;margin-bottom:24px;"><li style="margin-bottom:10px;">Tiered trade discounts across both warehouse stock and custom European imports.</li><li style="margin-bottom:10px;">Dedicated trade concierge manager managing production milestones and consolidated site deliveries.</li><li style="margin-bottom:10px;">Access to high-resolution 3D CAD, Revit, and SketchUp models for client renders.</li><li style="margin-bottom:10px;">Consolidated Australian Master Tax Invoices (GST compliant) under ABN 84 629 104 293.</li></ul><div style="background:#1C1C1C;color:#FFFFFF;border-radius:8px;padding:28px;text-align:center;margin-top:36px;"><h3 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;margin-bottom:8px;color:#C5A059;">Apply for Trade Verification</h3><p style="font-size:14px;color:#D0CECA;margin-bottom:18px;">Submit your ABN, studio details, and project requirements to activate your trade account.</p><a href="mailto:trade@essenzafurniture.com.au?subject=Essenza%20Trade%20Program%20Application" style="display:inline-block;background:#C5A059;color:#1C1C1C;padding:12px 28px;font-weight:700;font-size:12px;letter-spacing:0.08em;text-transform:uppercase;border-radius:4px;text-decoration:none;">Email Trade Concierge →</a></div></div>',
            ],
            'terms-conditions' => [
                'title'   => 'Terms & Conditions of Sale',
                'content' => '<div class="compliance-article" style="line-height:1.8;color:#2C2C2C;max-width:880px;margin:0 auto;font-size:15px;"><p style="font-size:14px;color:#6E6D6B;margin-bottom:20px;">Effective Date: 1 January 2026 &bull; Essenza Furniture Pty Ltd (ABN 84 629 104 293)</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">1. Master Agreement & Parties</h2><p style="margin-bottom:16px;">These Terms &amp; Conditions govern the purchase of all architectural furniture, bespoke commissions, and accessories supplied by Essenza Furniture Pty Ltd ("Essenza", "we", "us") across Australia. By completing an order via our online store or studio consultation, you agree to these terms.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">2. Pricing & Currency</h2><p style="margin-bottom:16px;">All transactions, prices, and quotations are stated in Australian Dollars (AUD) and are inclusive of 10% Australian Goods and Services Tax (GST) pursuant to the <em>A New Tax System (Goods and Services Tax) Act 1999</em>. Exactly one payment charge is authorized at checkout.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">3. Multi-Origin Sourcing & Deliveries</h2><p style="margin-bottom:16px;">Due to our transparent multi-origin fulfillment model, orders containing pieces from different origins (Sydney Warehouse, Australian Workshop, or Sea Freight Import) dispatch independently as each item meets quality clearance. Risk in goods passes to the purchaser upon completion of delivery to the nominated Australian address.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">4. Natural Materials & Variation</h2><p style="margin-bottom:16px;">Essenza products are crafted from authentic natural materials including Italian travertine, Carrara marble, and solid French oak. Natural variations in veining, colour tone, grain pattern, and mineral fissures are inherent hallmarks of organic materials and do not constitute manufacturing defects.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">5. Governing Law</h2><p style="margin-bottom:20px;">These terms are governed by the laws of New South Wales, Australia. The parties submit to the non-exclusive jurisdiction of the courts of NSW.</p></div>',
            ],
            'privacy-policy' => [
                'title'   => 'Privacy Policy & Australian Privacy Principles',
                'content' => '<div class="compliance-article" style="line-height:1.8;color:#2C2C2C;max-width:880px;margin:0 auto;font-size:15px;"><p style="font-size:14px;color:#6E6D6B;margin-bottom:20px;">Last Updated: 1 January 2026 &bull; Compliance: Privacy Act 1988 (Cth) &amp; Australian Privacy Principles (APPs)</p><p style="margin-bottom:20px;">Essenza Furniture Pty Ltd (ABN 84 629 104 293) is committed to protecting your personal privacy in accordance with the <em>Privacy Act 1988 (Cth)</em> and the thirteen Australian Privacy Principles (APPs).</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">1. Information We Collect</h2><p style="margin-bottom:16px;">We collect personal information necessary to provide architectural furniture, process tax invoices, and complete white-glove delivery. This includes your name, delivery address, billing address, telephone number, email, and transactional history.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">2. Payment Security & PCI-DSS Compliance</h2><p style="margin-bottom:16px;">Credit card and digital wallet details are processed directly through Stripe Payments Australia Pty Ltd under bank-grade PCI-DSS Level 1 encryption. Essenza does not store or access your complete card numbers on our local servers.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">3. Disclosure to Freight Partners</h2><p style="margin-bottom:16px;">To facilitate accurate multi-origin dispatch and white-glove installation, your delivery contact details are shared securely with verified courier partners (such as Australia Post, Direct Freight Express, or specialized two-man furniture logistics teams).</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">4. Access & Inquiries</h2><p style="margin-bottom:20px;">To access, update, or request deletion of your personal data, contact our Privacy Officer at <a href="mailto:privacy@essenzafurniture.com.au" style="color:#C5A059;font-weight:600;">privacy@essenzafurniture.com.au</a>.</p></div>',
            ],
            'warranty-returns' => [
                'title'   => 'Consumer Guarantees, Warranty & Returns Policy',
                'content' => '<div class="compliance-article" style="line-height:1.8;color:#2C2C2C;max-width:880px;margin:0 auto;font-size:15px;"><div style="background:#F0FDF4;border:1px solid #BBF7D0;color:#166534;padding:16px 20px;border-radius:6px;margin-bottom:24px;"><strong>Australian Consumer Law Notice:</strong> Our goods come with guarantees that cannot be excluded under the Australian Consumer Law (ACL). You are entitled to a replacement or refund for a major failure and compensation for any other reasonably foreseeable loss or damage.</div><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">1. Essenza Structural Warranty</h2><p style="margin-bottom:16px;">We build furniture intended to endure for generations. In addition to statutory rights under the ACL, Essenza warrants all products against structural and joinery defects:</p><ul style="margin-left:20px;margin-bottom:24px;"><li style="margin-bottom:8px;"><strong>10-Year Structural Warranty:</strong> Solid timber frames, internal joinery, and structural travertine support columns.</li><li style="margin-bottom:8px;"><strong>5-Year Cushioning Warranty:</strong> High-resilience internal foam cores, webbing, and spring suspension systems.</li><li style="margin-bottom:8px;"><strong>2-Year Surface Warranty:</strong> Hardware mechanisms, drawer runners, and bespoke upholstery stitching.</li></ul><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">2. 30-Day Return Period (In-Stock Sydney Warehouse)</h2><p style="margin-bottom:16px;">For standard catalog items dispatched from our Sydney Warehouse, we offer a 30-day return policy. Items must be in pristine, unblemished condition with original packaging intact.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">3. Bespoke & Custom Commission Orders</h2><p style="margin-bottom:20px;">Custom-dimensioned stone tables and custom-upholstered pieces crafted to order cannot be returned for change of mind once stone cutting or leather cutting has commenced. Statutory consumer guarantees apply in full.</p></div>',
            ],
            'biosecurity' => [
                'title'   => 'Timber Import & Biosecurity Compliance',
                'content' => '<div class="compliance-article" style="line-height:1.8;color:#2C2C2C;max-width:880px;margin:0 auto;font-size:15px;"><p style="font-size:18px;color:#1C1C1C;font-family:\'Cormorant Garamond\',serif;line-height:1.6;margin-bottom:24px;">Essenza Furniture operates in strict compliance with the Commonwealth <em>Illegal Logging Prohibition Act 2012</em> and the Australian <em>Biosecurity Act 2015</em>.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">1. Due Diligence & Legally Harvested Timber</h2><p style="margin-bottom:16px;">Every shipment of European French Oak, Italian Walnut, and Scandinavian Ash undergoes exhaustive supply chain due diligence prior to arrival in Australia. We only partner with PEFC and FSC-certified European sawmills that adhere to strict ecological reforestation standards.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">2. Department of Agriculture (DAFF) Biosecurity Clearance</h2><p style="margin-bottom:16px;">All timber imported into Australian ports is inspected and treated in accordance with Department of Agriculture, Fisheries and Forestry (DAFF) biosecurity protocols. We maintain comprehensive phytosanitary certificates, kiln-drying records, and fumigation documentation to safeguard Australia\'s unique agricultural environment.</p><h2 style="font-family:\'Cormorant Garamond\',serif;font-size:24px;color:#1C1C1C;margin:28px 0 12px;">3. Stone Quarry Sustainability</h2><p style="margin-bottom:20px;">Our natural travertine and marble blocks are sourced directly from historical quarries in Tivoli and Carrara, Italy, ensuring ethical extraction practices and direct artisanal provenance without exploitative intermediary trading.</p></div>',
            ],
        ];

        foreach ( $pages as $slug => $data ) {
            $existing = get_page_by_path( $slug );
            if ( ! $existing ) {
                wp_insert_post( [
                    'post_title'     => $data['title'],
                    'post_name'      => $slug,
                    'post_content'   => $data['content'],
                    'post_status'    => 'publish',
                    'post_type'      => 'page',
                    'comment_status' => 'closed',
                ] );
            }
        }
    }

    /**
     * Public Order Tracking Shortcode Handler
     */
    public static function render_public_order_tracker_shortcode() {
        ob_start();

        $order_id = isset( $_REQUEST['order_id'] ) ? absint( wp_unslash( $_REQUEST['order_id'] ) ) : 0;
        $email    = isset( $_REQUEST['email'] ) ? sanitize_email( wp_unslash( $_REQUEST['email'] ) ) : '';
        $error    = '';
        $order    = null;

        if ( $order_id > 0 && ! empty( $email ) ) {
            $potential_order = wc_get_order( $order_id );
            if ( $potential_order && strtolower( trim( $potential_order->get_billing_email() ) ) === strtolower( trim( $email ) ) ) {
                $order = $potential_order;
            } else {
                $error = __( 'No matching order was found for that Order ID and Billing Email. Please check your order confirmation details and try again.', 'essenza-fulfillment' );
            }
        }
        ?>
        <div class="essenza-public-tracker-canvas" style="max-width:960px;margin:2rem auto 5rem;padding:0 1.5rem;">
            
            <header style="text-align:center;margin-bottom:2.5rem;">
                <span style="font-size:11px;font-weight:700;letter-spacing:0.18em;text-transform:uppercase;color:#C5A059;display:block;margin-bottom:6px;">Client Concierge Portal</span>
                <h1 style="font-family:'Cormorant Garamond',Georgia,serif;font-size:38px;color:#1C1C1C;margin:0 0 10px 0;">Track Your Commissions</h1>
                <p style="font-size:15px;color:#6E6D6B;max-width:600px;margin:0 auto;line-height:1.6;">Enter your Order ID and Billing Email to view live multi-origin dispatch milestones, carrier tracking, and download your Australian Tax Invoice without logging in.</p>
            </header>

            <!-- Lookup Form Card -->
            <div style="background:#FFFFFF;border:1px solid #EDECE9;border-radius:12px;padding:2rem;box-shadow:0 6px 24px rgba(0,0,0,0.03);margin-bottom:2.5rem;">
                <?php if ( ! empty( $error ) ) : ?>
                    <div style="background:#FEF2F2;border:1px solid #FECACA;color:#991B1B;padding:12px 16px;border-radius:6px;font-size:13px;margin-bottom:1.5rem;">
                        <?php echo esc_html( $error ); ?>
                    </div>
                <?php endif; ?>

                <form method="get" action="" style="display:grid;grid-template-columns:1fr 1fr auto;gap:1.25rem;align-items:end;">
                    <div>
                        <label style="display:block;font-size:11px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;color:#4A4A4A;margin-bottom:6px;">Order ID</label>
                        <input type="number" name="order_id" value="<?php echo $order_id ? esc_attr( $order_id ) : ''; ?>" placeholder="e.g. 1042" required style="width:100%;height:48px;padding:0 14px;border:1px solid #DCDAD5;border-radius:4px;background:#FAF9F7;font-size:15px;box-sizing:border-box;">
                    </div>
                    <div>
                        <label style="display:block;font-size:11px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;color:#4A4A4A;margin-bottom:6px;">Billing Email</label>
                        <input type="email" name="email" value="<?php echo esc_attr( $email ); ?>" placeholder="e.g. client@example.com.au" required style="width:100%;height:48px;padding:0 14px;border:1px solid #DCDAD5;border-radius:4px;background:#FAF9F7;font-size:15px;box-sizing:border-box;">
                    </div>
                    <div>
                        <button type="submit" style="height:48px;padding:0 28px;background:#1C1C1C;color:#FFFFFF;border:none;border-radius:4px;font-size:12px;font-weight:600;letter-spacing:0.08em;text-transform:uppercase;cursor:pointer;">
                            Locate Order &rarr;
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tracking Results -->
            <?php if ( $order ) : ?>
                <div class="essenza-public-order-result">
                    <?php 
                    self::render_customer_order_shipments_tracker( $order ); 
                    self::render_invoice_download_button( $order );
                    ?>
                </div>
            <?php endif; ?>

        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Handle Tokenized 1-Click Magic Link Authentication
     */
    public static function handle_magic_auth_login() {
        if ( isset( $_GET['essenza_auth'] ) && isset( $_GET['uid'] ) ) {
            $token   = sanitize_text_field( $_GET['essenza_auth'] );
            $user_id = intval( $_GET['uid'] );

            $user = get_user_by( 'id', $user_id );
            if ( ! $user ) {
                return;
            }

            $stored_token = get_user_meta( $user_id, '_essenza_magic_token', true );
            $expiry       = intval( get_user_meta( $user_id, '_essenza_magic_token_exp', true ) );

            if ( ! empty( $stored_token ) && hash_equals( $stored_token, $token ) && $expiry > time() ) {
                wp_set_current_user( $user_id );
                wp_set_auth_cookie( $user_id, true );
                delete_user_meta( $user_id, '_essenza_magic_token' );

                wc_add_notice( sprintf( __( 'Welcome back, %s! You have logged in securely via 1-Click Verification.', 'essenza-fulfillment' ), esc_html( $user->display_name ) ), 'notice' );
                wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
                exit;
            } else {
                wc_add_notice( __( 'Your 1-click login link has expired or is invalid. Please enter your email below to receive a new link.', 'essenza-fulfillment' ), 'error' );
            }
        }
    }

    /**
     * Render Passwordless Magic Link Request Form on Login Screen
     */
    public static function render_magic_link_request_ui() {
        echo '<div class="essenza-magic-link-box" style="margin-top:24px;padding:20px;background:#F9F8F6;border:1px solid #E8E5DF;border-radius:8px;">';
        echo '<h4 style="font-family:\'Cormorant Garamond\',Georgia,serif;font-size:18px;margin:0 0 6px 0;color:#1C1C1C;">🔑 Passwordless 1-Click Login</h4>';
        echo '<p style="font-size:13px;color:#6E6D6B;margin:0 0 14px 0;">Existing Essenza or Shopify customer? Enter your email address to receive an instant secure login link.</p>';
        echo '<form method="post" action="" style="display:flex;gap:10px;">';
        wp_nonce_field( 'essenza_request_magic_link', 'essenza_magic_nonce' );
        echo '<input type="email" name="essenza_customer_email" placeholder="your.email@example.com.au" required style="flex:1;padding:10px 14px;border:1px solid #E8E5DF;border-radius:4px;font-size:13px;">';
        echo '<button type="submit" name="essenza_send_magic" value="1" style="background:#1C1C1C;color:#FFFFFF;padding:10px 18px;border-radius:4px;font-size:12px;font-weight:600;letter-spacing:0.06em;text-transform:uppercase;">Send Link</button>';
        echo '</form>';
        echo '</div>';
    }

    /**
     * Process Customer Magic Link Request
     */
    public static function process_magic_link_request() {
        if ( isset( $_POST['essenza_send_magic'] ) && isset( $_POST['essenza_customer_email'] ) ) {
            check_admin_referer( 'essenza_request_magic_link', 'essenza_magic_nonce' );

            $email = sanitize_email( wp_unslash( $_POST['essenza_customer_email'] ) );
            $user  = get_user_by( 'email', $email );

            if ( $user ) {
                $token = hash_hmac( 'sha256', "{$user->ID}|{$email}|" . wp_salt( 'auth' ), wp_salt( 'secure_auth' ) );
                update_user_meta( $user->ID, '_essenza_magic_token', $token );
                update_user_meta( $user->ID, '_essenza_magic_token_exp', time() + 3600 ); // 1 hour validity

                $magic_url = add_query_arg( [
                    'essenza_auth' => $token,
                    'uid'          => $user->ID,
                ], wc_get_page_permalink( 'myaccount' ) );

                $subject = __( 'Your Secure 1-Click Login Link - Essenza Furniture', 'essenza-fulfillment' );
                $message = "Hello {$user->first_name},\n\nClick the link below to securely log into your Essenza Furniture account:\n\n{$magic_url}\n\nThis link will expire in 60 minutes.\n\nWarm regards,\nEssenza Furniture Client Concierge";

                wp_mail( $email, $subject, $message );
            }

            // Always display positive notice to prevent user enumeration
            wc_add_notice( __( 'If an account exists with that email, a secure 1-click login link has been dispatched to your inbox.', 'essenza-fulfillment' ), 'notice' );
            wp_safe_redirect( wc_get_page_permalink( 'myaccount' ) );
            exit;
        }
    }

    /**
     * Add "Download Tax Invoice" Action on Customer My Account Orders List
     */
    public static function add_tax_invoice_order_action( $actions, $order ) {
        if ( $order && in_array( $order->get_status(), [ 'processing', 'partially-shipped', 'completed' ], true ) ) {
            $actions['tax_invoice'] = [
                'url'  => wp_nonce_url( add_query_arg( [
                    'essenza_action' => 'tax_invoice',
                    'order_id'       => $order->get_id(),
                ], home_url( '/' ) ), 'essenza_tax_invoice' ),
                'name' => __( 'Tax Invoice (PDF/Print)', 'essenza-fulfillment' ),
            ];
        }
        return $actions;
    }

    /**
     * Render Invoice Download Button on Customer Order Detail View
     */
    public static function render_invoice_download_button( $order ) {
        if ( ! $order ) return;

        $invoice_url = wp_nonce_url( add_query_arg( [
            'essenza_action' => 'tax_invoice',
            'order_id'       => $order->get_id(),
        ], home_url( '/' ) ), 'essenza_tax_invoice' );

        echo '<div style="margin-top:20px;text-align:right;">';
        echo '<a href="' . esc_url( $invoice_url ) . '" target="_blank" style="display:inline-flex;align-items:center;gap:8px;padding:12px 20px;background:#1C1C1C;color:#FFFFFF;border-radius:4px;font-size:13px;font-weight:600;text-transform:uppercase;letter-spacing:0.08em;text-decoration:none;">';
        echo '<span>📄 View Australian Tax Invoice (ABN 84 629 104 293)</span>';
        echo '</a>';
        echo '</div>';
    }

    /**
     * Handle Australian Compliant Master Tax Invoice (GST 10%) View & Print
     */
    public static function handle_tax_invoice_download() {
        if ( isset( $_GET['essenza_action'] ) && $_GET['essenza_action'] === 'tax_invoice' && isset( $_GET['order_id'] ) ) {
            $nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) );
            if ( ! wp_verify_nonce( $nonce, 'essenza_tax_invoice' ) ) {
                wp_die( 'Security verification failed or link has expired.' );
            }

            $order_id = absint( $_GET['order_id'] );
            $order    = wc_get_order( $order_id );

            if ( ! $order ) {
                wp_die( 'Order not found.' );
            }

            // Security check: Only authorized store managers/admins or the owning customer can view
            $is_manager = current_user_can( 'manage_woocommerce' ) || current_user_can( 'administrator' );
            $is_owner   = is_user_logged_in() && get_current_user_id() === (int) $order->get_customer_id();
            if ( ! $is_manager && ! $is_owner ) {
                wp_die( 'Access denied. You do not have permission to view this invoice.' );
            }

            $shipments = $order->get_meta( '_essenza_shipments' ) ?: [];
            $total_paid = floatval( $order->get_total() );
            $gst_total  = floatval( $order->get_total_tax() );
            if ( $gst_total <= 0 ) {
                // If tax not computed separately, calculate standard Australian 1/11th inclusive GST
                $gst_total = round( $total_paid / 11, 2 );
            }
            $subtotal_ex_gst = $total_paid - $gst_total;

            ?>
            <!DOCTYPE html>
            <html lang="en-AU">
            <head>
                <meta charset="UTF-8">
                <title>TAX INVOICE #ESS-<?php echo esc_html( $order->get_id() ); ?> - Essenza Furniture</title>
                <style>
                    body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif; color: #1c1c1c; margin: 0; padding: 40px; background: #fdfdfd; }
                    .invoice-container { max-width: 820px; margin: 0 auto; background: #ffffff; padding: 48px; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.04); }
                    .header-grid { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #1c1c1c; padding-bottom: 24px; margin-bottom: 30px; }
                    .brand-name { font-size: 28px; font-weight: 700; letter-spacing: 0.15em; text-transform: uppercase; margin: 0; }
                    .brand-abn { font-size: 13px; color: #64748b; margin-top: 4px; }
                    .doc-title { font-size: 24px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.1em; color: #1c1c1c; text-align: right; }
                    .meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin-bottom: 36px; }
                    .meta-block h4 { font-size: 12px; text-transform: uppercase; letter-spacing: 0.1em; color: #94a3b8; margin: 0 0 8px 0; }
                    .meta-block p { font-size: 14px; line-height: 1.6; margin: 0; color: #334155; }
                    table.invoice-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
                    table.invoice-table th { background: #f8fafc; border-bottom: 2px solid #cbd5e1; text-align: left; padding: 12px 14px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.08em; color: #475569; }
                    table.invoice-table td { padding: 14px; border-bottom: 1px solid #e2e8f0; font-size: 14px; }
                    .origin-tag { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; font-weight: 600; margin-top: 4px; }
                    .origin-in_house { background: #dcfce7; color: #166534; }
                    .origin-local_supplier { background: #e0f2fe; color: #0369a1; }
                    .origin-overseas_import { background: #fef3c7; color: #92400e; }
                    .totals-box { margin-left: auto; width: 340px; border-top: 2px solid #1c1c1c; padding-top: 14px; }
                    .totals-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 14px; }
                    .totals-row.grand-total { font-size: 18px; font-weight: 700; border-top: 1px solid #e2e8f0; padding-top: 10px; margin-top: 6px; }
                    .print-btn-bar { text-align: right; margin-bottom: 20px; }
                    .print-btn { background: #1c1c1c; color: #ffffff; border: none; padding: 10px 20px; font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.08em; border-radius: 4px; cursor: pointer; }
                    @media print { .print-btn-bar { display: none; } body { padding: 0; background: #fff; } .invoice-container { border: none; box-shadow: none; padding: 0; } }
                </style>
            </head>
            <body>
                <div class="invoice-container">
                    <div class="print-btn-bar">
                        <button class="print-btn" onclick="window.print()">🖨️ Print / Save as PDF</button>
                    </div>

                    <div class="header-grid">
                        <div>
                            <h1 class="brand-name">ESSENZA FURNITURE</h1>
                            <div class="brand-abn">
                                <strong>ABN:</strong> 84 629 104 293 &bull; Australian GST Registered<br>
                                42 Elizabeth Bay Road, Sydney NSW 2011, Australia<br>
                                concierge@essenzafurniture.com.au &bull; www.essenzafurniture.com.au
                            </div>
                        </div>
                        <div>
                            <div class="doc-title">TAX INVOICE</div>
                            <div style="font-size:13px;color:#64748b;margin-top:6px;text-align:right;">
                                <strong>Invoice #:</strong> ESS-INV-<?php echo esc_html( $order->get_id() ); ?><br>
                                <strong>Date:</strong> <?php echo esc_html( $order->get_date_created() ? $order->get_date_created()->date( 'd F Y' ) : gmdate( 'd F Y' ) ); ?><br>
                                <strong>Payment:</strong> Paid via <?php echo esc_html( $order->get_payment_method_title() ?: 'Credit Card / Electronic Funds' ); ?>
                            </div>
                        </div>
                    </div>

                    <div class="meta-grid">
                        <div class="meta-block">
                            <h4>Billed & Delivered To:</h4>
                            <p>
                                <strong><?php echo esc_html( $order->get_formatted_billing_full_name() ); ?></strong><br>
                                <?php echo esc_html( $order->get_shipping_address_1() ); ?><br>
                                <?php echo esc_html( $order->get_shipping_city() . ', ' . $order->get_shipping_state() . ' ' . $order->get_shipping_postcode() ); ?><br>
                                Australia<br>
                                Phone: <?php echo esc_html( $order->get_billing_phone() ); ?> &bull; Email: <?php echo esc_html( $order->get_billing_email() ); ?>
                            </p>
                        </div>
                        <div class="meta-block">
                            <h4>Fulfillment Package Log:</h4>
                            <p style="font-size:13px;">
                                <?php
                                if ( ! empty( $shipments ) ) {
                                    foreach ( $shipments as $iid => $sh ) {
                                        $pname = $order->get_item( $iid ) ? $order->get_item( $iid )->get_name() : "Item #{$iid}";
                                        echo "&bull; <strong>" . esc_html( $pname ) . ":</strong> " . esc_html( $sh['carrier'] ?? 'Courier' );
                                        if ( ! empty( $sh['tracking'] ) ) {
                                            echo " [#" . esc_html( $sh['tracking'] ) . "]";
                                        }
                                        echo " &bull; <em>" . esc_html( ucfirst( $sh['status'] ?? 'processing' ) ) . "</em><br>";
                                    }
                                } else {
                                    echo "Standard Order Fulfillment (Consolidated)";
                                }
                                ?>
                            </p>
                        </div>
                    </div>

                    <table class="invoice-table">
                        <thead>
                            <tr>
                                <th style="width:50%;">Item Description & Sourcing Origin</th>
                                <th style="width:12%;text-align:center;">Qty</th>
                                <th style="width:18%;text-align:right;">Unit Price</th>
                                <th style="width:20%;text-align:right;">Total (AUD)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ( $order->get_items() as $item_id => $item ) :
                                $origin = $item->get_meta( '_fulfillment_origin' ) ?: 'in_house';
                                $origin_title = match( $origin ) {
                                    'overseas_import' => '🟡 Custom Overseas Import (Sea Freight)',
                                    'local_supplier'  => '🔵 Local Australian Workshop Maker',
                                    default           => '🟢 Sydney Distribution Warehouse',
                                };
                            ?>
                            <tr>
                                <td>
                                    <strong><?php echo esc_html( $item->get_name() ); ?></strong><br>
                                    <span class="origin-tag origin-<?php echo esc_attr( $origin ); ?>"><?php echo esc_html( $origin_title ); ?></span>
                                </td>
                                <td style="text-align:center;"><?php echo esc_html( $item->get_quantity() ); ?></td>
                                <td style="text-align:right;">$<?php echo number_format( floatval( $item->get_subtotal() ) / max( 1, $item->get_quantity() ), 2 ); ?></td>
                                <td style="text-align:right;">$<?php echo number_format( floatval( $item->get_total() ), 2 ); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <div class="totals-box">
                        <div class="totals-row">
                            <span>Subtotal (Ex-GST):</span>
                            <span>$<?php echo number_format( $subtotal_ex_gst - floatval( $order->get_shipping_total() ), 2 ); ?> AUD</span>
                        </div>
                        <div class="totals-row">
                            <span>Unified Delivery Freight:</span>
                            <span>$<?php echo number_format( floatval( $order->get_shipping_total() ), 2 ); ?> AUD</span>
                        </div>
                        <div class="totals-row">
                            <span>Australian GST (10% Included):</span>
                            <span>$<?php echo number_format( $gst_total, 2 ); ?> AUD</span>
                        </div>
                        <div class="totals-row grand-total">
                            <span>TOTAL AMOUNT (AUD):</span>
                            <span>$<?php echo number_format( $total_paid, 2 ); ?> AUD</span>
                        </div>
                    </div>

                    <div style="margin-top:48px;padding-top:20px;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8;text-align:center;">
                        This document constitutes a valid Tax Invoice for Australian Goods and Services Tax (GST) purposes under the A New Tax System (Goods and Services Tax) Act 1999.<br>
                        Essenza Furniture Pty Ltd &bull; ABN 84 629 104 293 &bull; Sydney, New South Wales, Australia.
                    </div>
                </div>
            </body>
            </html>
            <?php
            exit;
        }
    }

    /**
     * Setup default shipping zone & flat rates on activation if none exist
     */
    public static function on_activation() {
        // Ensure default Australia shipping zone has a Flat Rate
        $delivery_zones = WC_Shipping_Zones::get_zones();
        if ( empty( $delivery_zones ) ) {
            $zone = new WC_Shipping_Zone();
            $zone->set_zone_name( 'Australia (Domestic)' );
            $zone->set_zone_order( 1 );
            $zone->add_location( 'AU', 'country' );
            $zone->save();

            // Add Flat Rate method
            $instance_id = $zone->add_shipping_method( 'flat_rate' );
            $shipping_method = WC_Shipping_Zones::get_shipping_method( $instance_id );
            if ( $shipping_method ) {
                $shipping_method->init_instance_settings();
                $shipping_method->instance_settings['title'] = 'Furniture Freight / Standard Courier';
                $shipping_method->instance_settings['cost']  = '45.00';
                update_option( $shipping_method->get_instance_option_key(), $shipping_method->instance_settings );
            }
        }
    }
}

Essenza_Fulfillment_Core::init();
