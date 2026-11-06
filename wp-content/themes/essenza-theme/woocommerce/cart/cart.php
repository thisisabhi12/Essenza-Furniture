<?php
/**
 * Essenza Furniture - Luxury Multi-Origin Cart Template
 *
 * Line items are grouped by fulfillment tier (Warehouse, Artisan Supplier, Overseas Import)
 * with transparent split delivery notices, single payment summary, and zero recurring charges.
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 * @version 7.9.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_cart' ); ?>

<div class="essenza-cart-canvas">

    <!-- Transparent Split-Delivery Notice Banner -->
    <div class="essenza-split-notice-banner">
        <div class="banner-icon">✨</div>
        <div class="banner-text">
            <strong><?php esc_html_e( 'Bespoke Sourcing & Multi-Origin Dispatch', 'essenza-theme' ); ?></strong>
            <p><?php esc_html_e( 'Your items will be carefully crafted and dispatched as they become available. You will receive dedicated shipment tracking for each delivery at no extra recurring charge.', 'essenza-theme' ); ?></p>
        </div>
        <div class="banner-badge">
            <?php esc_html_e( 'Single Payment &bull; Master Invoice', 'essenza-theme' ); ?>
        </div>
    </div>

    <form class="woocommerce-cart-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
        <?php do_action( 'woocommerce_before_cart_table' ); ?>

        <?php
        // Organize cart items into the 3 fulfillment tiers
        $grouped_cart = [
            'warehouse'         => [],
            'external_supplier' => [],
            'overseas_import'   => [],
        ];

        foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
            $product_id = $cart_item['product_id'];
            $origin_raw = get_post_meta( $product_id, '_essenza_origin_source', true ) ?: get_post_meta( $product_id, '_essenza_origin_type', true );
            $origin     = class_exists( 'Essenza_Fulfillment_Core' ) ? Essenza_Fulfillment_Core::normalize_origin( $origin_raw ) : ( $origin_raw ?: 'warehouse' );

            if ( ! isset( $grouped_cart[ $origin ] ) ) {
                $origin = 'warehouse';
            }

            $grouped_cart[ $origin ][ $cart_item_key ] = $cart_item;
        }
        ?>

        <div class="essenza-cart-packages">
            <?php
            $pkg_index = 0;
            foreach ( $grouped_cart as $origin_key => $items ) :
                if ( empty( $items ) ) continue;
                $pkg_index++;

                $pkg_info = class_exists( 'Essenza_Fulfillment_Core' ) 
                    ? Essenza_Fulfillment_Core::get_origin_info( $origin_key )
                    : [
                        'title'       => ucfirst( $origin_key ),
                        'package_name'=> 'Package ' . $pkg_index,
                        'lead_time'   => 'Standard delivery',
                        'icon'        => '📦',
                    ];
            ?>
                <!-- Fulfillment Package Group Card -->
                <div class="essenza-package-card package-origin-<?php echo esc_attr( $origin_key ); ?>">
                    
                    <header class="essenza-package-header">
                        <div class="pkg-title-wrap">
                            <span class="pkg-icon"><?php echo esc_html( $pkg_info['icon'] ); ?></span>
                            <div>
                                <h3 class="pkg-name"><?php echo esc_html( $pkg_info['package_name'] ); ?></h3>
                                <span class="pkg-timeline"><?php echo esc_html( $pkg_info['lead_time'] ); ?></span>
                            </div>
                        </div>
                        <span class="pkg-count"><?php printf( _n( '%s Item', '%s Items', count( $items ), 'essenza-theme' ), count( $items ) ); ?></span>
                    </header>

                    <table class="shop_table shop_table_responsive cart woocommerce-cart-form__contents essenza-cart-table">
                        <thead>
                            <tr>
                                <th class="product-remove">&nbsp;</th>
                                <th class="product-thumbnail">&nbsp;</th>
                                <th class="product-name"><?php esc_html_e( 'Item Description', 'essenza-theme' ); ?></th>
                                <th class="product-price"><?php esc_html_e( 'Price (AUD)', 'essenza-theme' ); ?></th>
                                <th class="product-quantity"><?php esc_html_e( 'Quantity', 'essenza-theme' ); ?></th>
                                <th class="product-subtotal"><?php esc_html_e( 'Subtotal', 'essenza-theme' ); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ( $items as $cart_item_key => $cart_item ) :
                                $_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
                                $product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

                                if ( $_product && $_product->exists() && $cart_item['quantity'] > 0 && apply_filters( 'woocommerce_cart_item_visible', true, $cart_item, $cart_item_key ) ) :
                                    $product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );
                            ?>
                                <tr class="woocommerce-cart-form__cart-item <?php echo esc_attr( apply_filters( 'woocommerce_cart_item_class', 'cart_item', $cart_item, $cart_item_key ) ); ?>">

                                    <td class="product-remove">
                                        <?php
                                        echo apply_filters(
                                            'woocommerce_cart_item_remove_link',
                                            sprintf(
                                                '<a href="%s" class="remove" aria-label="%s" data-product_id="%s" data-product_sku="%s">&times;</a>',
                                                esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
                                                /* translators: %s is the product name */
                                                esc_attr( sprintf( __( 'Remove %s from cart', 'essenza-theme' ), wp_strip_all_tags( $_product->get_name() ) ) ),
                                                esc_attr( $product_id ),
                                                esc_attr( $_product->get_sku() )
                                            ),
                                            $cart_item_key
                                        );
                                        ?>
                                    </td>

                                    <td class="product-thumbnail">
                                        <?php
                                        $thumbnail = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );

                                        if ( ! $product_permalink ) {
                                            echo $thumbnail; // PHPCS: XSS ok.
                                        } else {
                                            printf( '<a href="%s">%s</a>', esc_url( $product_permalink ), $thumbnail ); // PHPCS: XSS ok.
                                        }
                                        ?>
                                    </td>

                                    <td class="product-name" data-title="<?php esc_attr_e( 'Product', 'essenza-theme' ); ?>">
                                        <?php
                                        if ( ! $product_permalink ) {
                                            echo wp_kses_post( $_product->get_name() . '&nbsp;' );
                                        } else {
                                            echo wp_kses_post( apply_filters( 'woocommerce_cart_item_name', sprintf( '<a href="%s" class="item-title">%s</a>', esc_url( $product_permalink ), $_product->get_name() ), $cart_item, $cart_item_key ) );
                                        }

                                        do_action( 'woocommerce_after_cart_item_name', $cart_item, $cart_item_key );

                                        // Meta data
                                        echo wc_get_formatted_cart_item_data( $cart_item ); // PHPCS: XSS ok.

                                        // Backorder notification
                                        if ( $_product->backorders_require_notification() && $_product->is_on_backorder( $cart_item['quantity'] ) ) {
                                            echo wp_kses_post( apply_filters( 'woocommerce_cart_item_backorder_notification', '<p class="backorder_notification">' . esc_html__( 'Available on backorder', 'essenza-theme' ) . '</p>', $product_id ) );
                                        }
                                        ?>
                                    </td>

                                    <td class="product-price" data-title="<?php esc_attr_e( 'Price', 'essenza-theme' ); ?>">
                                        <?php
                                        echo apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key ); // PHPCS: XSS ok.
                                        ?>
                                    </td>

                                    <td class="product-quantity" data-title="<?php esc_attr_e( 'Quantity', 'essenza-theme' ); ?>">
                                        <?php
                                        if ( $_product->is_sold_individually() ) {
                                            $min_quantity = 1;
                                            $max_quantity = 1;
                                        } else {
                                            $min_quantity = 0;
                                            $max_quantity = $_product->get_max_purchase_quantity();
                                        }

                                        $product_quantity = woocommerce_quantity_input(
                                            [
                                                'input_name'   => "cart[{$cart_item_key}][qty]",
                                                'input_value'  => $cart_item['quantity'],
                                                'max_value'    => $max_quantity,
                                                'min_value'    => $min_quantity,
                                                'product_name' => $_product->get_name(),
                                            ],
                                            $_product,
                                            false
                                        );

                                        echo apply_filters( 'woocommerce_cart_item_quantity', $product_quantity, $cart_item_key, $cart_item ); // PHPCS: XSS ok.
                                        ?>
                                    </td>

                                    <td class="product-subtotal" data-title="<?php esc_attr_e( 'Subtotal', 'essenza-theme' ); ?>">
                                        <?php
                                        echo apply_filters( 'woocommerce_cart_item_subtotal', WC()->cart->get_product_subtotal( $_product, $cart_item['quantity'] ), $cart_item, $cart_item_key ); // PHPCS: XSS ok.
                                        ?>
                                    </td>
                                </tr>
                            <?php
                                endif;
                            endforeach;
                            ?>
                        </tbody>
                    </table>

                </div>
            <?php endforeach; ?>
        </div>

        <div class="essenza-cart-actions-bar">
            <?php if ( wc_coupons_enabled() ) { ?>
                <div class="coupon">
                    <input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="<?php esc_attr_e( 'Concierge Code / Coupon', 'essenza-theme' ); ?>" />
                    <button type="submit" class="button" name="apply_coupon" value="<?php esc_attr_e( 'Apply', 'essenza-theme' ); ?>"><?php esc_html_e( 'Apply Code', 'essenza-theme' ); ?></button>
                    <?php do_action( 'woocommerce_cart_coupon' ); ?>
                </div>
            <?php } ?>

            <button type="submit" class="button update-cart-btn" name="update_cart" value="<?php esc_attr_e( 'Update cart', 'essenza-theme' ); ?>"><?php esc_html_e( 'Update Cart', 'essenza-theme' ); ?></button>

            <?php do_action( 'woocommerce_cart_actions' ); ?>
            <?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
        </div>

        <?php do_action( 'woocommerce_after_cart_table' ); ?>
    </form>

    <?php do_action( 'woocommerce_before_cart_collaterals' ); ?>

    <div class="cart-collaterals">
        <?php
        /**
         * Cart collaterals hook.
         *
         * @hooked woocommerce_cross_sell_display
         * @hooked woocommerce_cart_totals - 10
         */
        do_action( 'woocommerce_cart_collaterals' );
        ?>
    </div>

</div>

<?php do_action( 'woocommerce_after_cart' ); ?>

