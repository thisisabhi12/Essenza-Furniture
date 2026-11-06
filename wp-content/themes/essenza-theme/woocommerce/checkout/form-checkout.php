<?php
/**
 * Essenza Furniture - Luxury Split-Fulfillment Checkout Template
 *
 * Ensures: Exactly ONE checkout transaction, ONE total charge (AUD),
 * ONE master Australian tax invoice, and transparent split package review.
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 * @version 3.5.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

do_action( 'woocommerce_before_checkout_form', $checkout );

// If checkout registration is disabled and not logged in, the user cannot checkout.
if ( ! $checkout->is_registration_enabled() && $checkout->is_registration_required() && ! is_user_logged_in() ) {
	echo esc_html( apply_filters( 'woocommerce_checkout_must_be_logged_in_message', __( 'You must be logged in to checkout.', 'woocommerce' ) ) );
	return;
}
?>

<div class="essenza-checkout-canvas">

    <form name="checkout" method="post" class="checkout woocommerce-checkout essenza-checkout-grid" action="<?php echo esc_url( wc_get_checkout_url() ); ?>" enctype="multipart/form-data">

        <!-- Column 1: Client Delivery & Billing Details -->
        <div class="essenza-checkout-col-details">
            <?php if ( $checkout->get_checkout_fields() ) : ?>

                <?php do_action( 'woocommerce_checkout_before_customer_details' ); ?>

                <div class="col2-set" id="customer_details">
                    <div class="col-1">
                        <?php do_action( 'woocommerce_checkout_billing' ); ?>
                    </div>

                    <div class="col-2">
                        <?php do_action( 'woocommerce_checkout_shipping' ); ?>
                    </div>
                </div>

                <?php do_action( 'woocommerce_checkout_after_customer_details' ); ?>

            <?php endif; ?>
        </div>

        <!-- Column 2: Multi-Origin Package Review, Freight & Single Master Payment -->
        <div class="essenza-checkout-col-review">
            
            <div class="essenza-review-card">
                
                <!-- Transparent Sourcing Notice -->
                <div class="essenza-split-notice-banner checkout-variant">
                    <div class="banner-icon">✨</div>
                    <div class="banner-text">
                        <strong><?php esc_html_e( 'Bespoke Sourcing Transparency', 'essenza-theme' ); ?></strong>
                        <p><?php esc_html_e( 'Your items will be crafted and dispatched as they become available. Dedicated tracking will be provided per shipment at no extra recurring charge.', 'essenza-theme' ); ?></p>
                    </div>
                </div>

                <h3 id="order_review_heading" class="essenza-review-title">
                    <?php esc_html_e( 'Commission Summary & Payment', 'essenza-theme' ); ?>
                </h3>

                <?php do_action( 'woocommerce_checkout_before_order_review' ); ?>

                <div id="order_review" class="woocommerce-checkout-review-order">
                    <?php do_action( 'woocommerce_checkout_order_review' ); ?>
                </div>

                <?php do_action( 'woocommerce_checkout_after_order_review' ); ?>

            </div>

        </div>

    </form>

</div>

<?php do_action( 'woocommerce_after_checkout_form', $checkout ); ?>

