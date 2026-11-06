<?php
/**
 * Essenza Furniture - Luxury Mini-Cart / Shopping Bag Drawer Template
 *
 * Implements a refined Italian minimalist aesthetic:
 * - Decoupled thumbnail and details container
 * - Dedicated title & remove button row (no overlapping)
 * - Transparent multi-origin fulfillment badge with dispatch timeline
 * - Clean Qty & AUD price row
 * - Single checkout payment summary & luxury action buttons
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 * @version 11.2.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_mini_cart' ); ?>

<?php if ( WC()->cart && ! WC()->cart->is_empty() ) : ?>

	<ul class="woocommerce-mini-cart cart_list product_list_widget <?php echo esc_attr( $args['list_class'] ?? '' ); ?> essenza-mini-cart-list">
		<?php
		do_action( 'woocommerce_before_mini_cart_contents' );

		foreach ( WC()->cart->get_cart() as $cart_item_key => $cart_item ) {
			$_product   = apply_filters( 'woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key );
			$product_id = apply_filters( 'woocommerce_cart_item_product_id', $cart_item['product_id'], $cart_item, $cart_item_key );

			$visible = apply_filters( 'woocommerce_widget_cart_item_visible', true, $cart_item, $cart_item_key );

			if ( $_product instanceof WC_Product && $_product->exists() && $cart_item['quantity'] > 0 && $visible ) {
				$cart_item_name    = WC()->cart->get_item_product_name( $cart_item, $_product );
				$product_name      = apply_filters( 'woocommerce_cart_item_name', $cart_item_name, $cart_item, $cart_item_key );
				$thumbnail         = apply_filters( 'woocommerce_cart_item_thumbnail', $_product->get_image( 'woocommerce_thumbnail' ), $cart_item, $cart_item_key );
				$product_price     = apply_filters( 'woocommerce_cart_item_price', WC()->cart->get_product_price( $_product ), $cart_item, $cart_item_key );
				$product_permalink = apply_filters( 'woocommerce_cart_item_permalink', $_product->is_visible() ? $_product->get_permalink( $cart_item ) : '', $cart_item, $cart_item_key );

				// Multi-origin fulfillment metadata resolution
				$origin_raw  = get_post_meta( $product_id, '_essenza_origin_source', true ) ?: get_post_meta( $product_id, '_essenza_origin_type', true );
				$origin_info = class_exists( 'Essenza_Fulfillment_Core' ) ? Essenza_Fulfillment_Core::get_origin_info( $origin_raw ) : null;
				$custom_lead = get_post_meta( $product_id, '_essenza_lead_time_label', true );
				$lead_time   = ! empty( $custom_lead ) ? $custom_lead : ( $origin_info['lead_time'] ?? '' );
				?>
				<li class="woocommerce-mini-cart-item <?php echo esc_attr( apply_filters( 'woocommerce_mini_cart_item_class', 'mini_cart_item', $cart_item, $cart_item_key ) ); ?> essenza-mini-item">
					
					<!-- Product Thumbnail -->
					<div class="essenza-mini-thumb">
						<?php if ( empty( $product_permalink ) ) : ?>
							<?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<?php else : ?>
							<a href="<?php echo esc_url( $product_permalink ); ?>">
								<?php echo $thumbnail; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</a>
						<?php endif; ?>
					</div>

					<!-- Product Details -->
					<div class="essenza-mini-details">
						<div class="essenza-mini-title-wrap">
							<?php if ( empty( $product_permalink ) ) : ?>
								<span class="essenza-mini-title"><?php echo wp_kses_post( $product_name ); ?></span>
							<?php else : ?>
								<a href="<?php echo esc_url( $product_permalink ); ?>" class="essenza-mini-title">
									<?php echo wp_kses_post( $product_name ); ?>
								</a>
							<?php endif; ?>

							<?php
							echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
								'woocommerce_cart_item_remove_link',
								sprintf(
									'<a role="button" href="%s" class="remove remove_from_cart_button essenza-mini-remove" aria-label="%s" data-product_id="%s" data-cart_item_key="%s" data-product_sku="%s" data-success_message="%s" title="%s">&times;</a>',
									esc_url( wc_get_cart_remove_url( $cart_item_key ) ),
									esc_attr( sprintf( __( 'Remove %s from cart', 'woocommerce' ), wp_strip_all_tags( $product_name ) ) ),
									esc_attr( $product_id ),
									esc_attr( $cart_item_key ),
									esc_attr( $_product->get_sku() ),
									esc_attr( sprintf( __( '&ldquo;%s&rdquo; has been removed from your cart', 'woocommerce' ), wp_strip_all_tags( $product_name ) ) ),
									esc_attr__( 'Remove item', 'essenza-theme' )
								),
								$cart_item_key
							);
							?>
						</div>

						<!-- Origin & Dispatch Badge -->
						<?php if ( ! empty( $origin_info ) ) : ?>
							<div class="essenza-mini-origin-badge origin-<?php echo esc_attr( $origin_info['key'] ); ?>">
								<span class="origin-icon" aria-hidden="true"><?php echo esc_html( $origin_info['icon'] ); ?></span>
								<div class="origin-meta">
									<strong class="origin-name"><?php echo esc_html( $origin_info['title'] ); ?></strong>
									<span class="origin-lead"><?php echo esc_html( $lead_time ); ?></span>
								</div>
							</div>
						<?php endif; ?>

						<!-- Quantity & Price Row -->
						<div class="essenza-mini-price-row">
							<span class="essenza-mini-qty"><?php esc_html_e( 'Qty:', 'essenza-theme' ); ?> <strong><?php echo esc_html( $cart_item['quantity'] ); ?></strong></span>
							<span class="essenza-mini-price"><?php echo $product_price; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
						</div>
					</div>

				</li>
				<?php
			}
		}

		do_action( 'woocommerce_mini_cart_contents' );
		?>
	</ul>

	<!-- Split-Fulfillment Transparency Note -->
	<div class="essenza-mini-fulfillment-notice">
		<span class="notice-icon">✨</span>
		<p class="notice-text">
			<?php esc_html_e( 'Commissions dispatch independently per origin at no extra recurring fee.', 'essenza-theme' ); ?>
		</p>
	</div>

	<!-- Drawer Cart Subtotal -->
	<div class="woocommerce-mini-cart__total total essenza-mini-total">
		<?php
		/**
		 * Hook: woocommerce_widget_shopping_cart_total.
		 *
		 * @hooked woocommerce_widget_shopping_cart_subtotal - 10
		 */
		do_action( 'woocommerce_widget_shopping_cart_total' );
		?>
	</div>

	<?php do_action( 'woocommerce_widget_shopping_cart_before_buttons' ); ?>

	<!-- Drawer Action Buttons -->
	<div class="woocommerce-mini-cart__buttons buttons essenza-mini-buttons">
		<a href="<?php echo esc_url( wc_get_cart_url() ); ?>" class="button wc-forward essenza-btn-view-cart">
			<?php esc_html_e( 'View Sanctuary Bag', 'essenza-theme' ); ?>
		</a>
		<a href="<?php echo esc_url( wc_get_checkout_url() ); ?>" class="button checkout wc-forward essenza-btn-checkout">
			<?php esc_html_e( 'Proceed to Checkout', 'essenza-theme' ); ?>
		</a>
	</div>

	<?php do_action( 'woocommerce_widget_shopping_cart_after_buttons' ); ?>

<?php else : ?>

	<div class="essenza-mini-empty-state">
		<div class="empty-icon">🛋️</div>
		<h4 class="empty-title"><?php esc_html_e( 'Your Sanctuary Bag is Empty', 'essenza-theme' ); ?></h4>
		<p class="empty-desc"><?php esc_html_e( 'Explore our curated architectural furniture collections crafted across Sydney, Melbourne, and Italy.', 'essenza-theme' ); ?></p>
		<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>" class="btn-primary empty-btn">
			<?php esc_html_e( 'Explore Collections', 'essenza-theme' ); ?>
		</a>
	</div>

<?php endif; ?>

<?php do_action( 'woocommerce_after_mini_cart' ); ?>

