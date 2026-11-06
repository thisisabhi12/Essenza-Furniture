<?php
/**
 * Essenza Furniture - Order Details Template
 *
 * Displays Master Order confirmation as "Paid in Full",
 * renders multi-origin package grouping, and displays interactive
 * 6-stage shipment milestones with dedicated carrier links.
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 * @version 9.0.0
 */

defined( 'ABSPATH' ) || exit;

$order = wc_get_order( $order_id );

if ( ! $order ) {
	return;
}

$order_items           = $order->get_items( apply_filters( 'woocommerce_purchase_order_item_types', 'line_item' ) );
$show_purchase_note    = $order->has_status( apply_filters( 'woocommerce_purchase_note_order_statuses', [ 'completed', 'processing' ] ) );
$downloads             = $order->get_downloadable_items();
$show_downloads        = $order->has_downloadable_item() && $order->is_download_permitted();

if ( $show_downloads ) {
	wc_get_template(
		'order/order-downloads.php',
		[
			'downloads'  => $downloads,
			'show_title' => true,
		]
	);
}
?>
<section class="woocommerce-order-details essenza-order-details-canvas">
	<?php do_action( 'woocommerce_order_details_before_order_table', $order ); ?>

    <!-- Master Order Payment & Fulfillment Banner -->
    <div class="essenza-order-master-header">
        <div class="master-header-left">
            <span class="master-tag"><?php esc_html_e( 'Master Commission Order', 'essenza-theme' ); ?></span>
            <h2 class="master-title">
                <?php printf( esc_html__( 'Order #%s', 'essenza-theme' ), esc_html( $order->get_order_number() ) ); ?>
            </h2>
            <p class="master-subtitle">
                <?php printf( esc_html__( 'Authorized on %s &bull; Total: %s AUD', 'essenza-theme' ), wc_format_datetime( $order->get_date_created() ), $order->get_formatted_order_total() ); ?>
            </p>
        </div>
        <div class="master-header-right">
            <span class="paid-in-full-pill">
                ✓ <?php esc_html_e( 'Paid in Full — Single Payment', 'essenza-theme' ); ?>
            </span>
            <a href="<?php echo esc_url( wp_nonce_url( add_query_arg( [ 'essenza_action' => 'tax_invoice', 'order_id' => $order->get_id() ], home_url( '/' ) ), 'essenza_tax_invoice' ) ); ?>" target="_blank" class="tax-invoice-link-btn">
                📄 <?php esc_html_e( 'Tax Invoice (PDF/Print)', 'essenza-theme' ); ?>
            </a>
        </div>
    </div>

    <!-- Multi-Origin Line Item Tracking Stepper -->
    <?php
    if ( class_exists( 'Essenza_Fulfillment_Core' ) ) {
        Essenza_Fulfillment_Core::render_customer_order_shipments_tracker( $order );
    }
    ?>

	<h3 class="woocommerce-order-details__title" style="margin-top:2.5rem;font-family:var(--font-serif);font-size:1.6rem;color:var(--color-dark);">
        <?php esc_html_e( 'Itemized Financial Ledger', 'essenza-theme' ); ?>
    </h3>

	<table class="woocommerce-table woocommerce-table--order-details shop_table order_details essenza-financial-table">
		<thead>
			<tr>
				<th class="woocommerce-table__product-name product-name"><?php esc_html_e( 'Product & Sourcing Origin', 'essenza-theme' ); ?></th>
				<th class="woocommerce-table__product-table product-total"><?php esc_html_e( 'Total (AUD)', 'essenza-theme' ); ?></th>
			</tr>
		</thead>

		<tbody>
			<?php
			do_action( 'woocommerce_order_details_before_order_table_items', $order );

			foreach ( $order_items as $item_id => $item ) {
				$product = $item->get_product();

				wc_get_template(
					'order/order-details-item.php',
					[
						'order'              => $order,
						'item_id'            => $item_id,
						'item'               => $item,
						'show_purchase_note' => $show_purchase_note,
						'purchase_note'      => $product ? $product->get_purchase_note() : '',
						'product'            => $product,
					]
				);
			}

			do_action( 'woocommerce_order_details_after_order_table_items', $order );
			?>
		</tbody>

		<tfoot>
			<?php
			foreach ( $order->get_order_item_totals() as $key => $total ) {
				?>
					<tr>
						<th scope="row"><?php echo esc_html( $total['label'] ); ?></th>
						<td><?php echo wp_kses_post( $total['value'] ); ?></td>
					</tr>
				<?php
			}
			?>
			<?php if ( $order->get_customer_note() ) : ?>
				<tr>
					<th><?php esc_html_e( 'Concierge Note:', 'essenza-theme' ); ?></th>
					<td><?php echo wp_kses_post( nl2br( wptexturize( $order->get_customer_note() ) ) ); ?></td>
				</tr>
			<?php endif; ?>
		</tfoot>
	</table>

	<?php do_action( 'woocommerce_order_details_after_order_table', $order ); ?>
</section>

<?php
/**
 * Action hook fired after the order details.
 *
 * @since 4.4.0
 * @param WC_Order $order Order data.
 */
do_action( 'woocommerce_after_order_details', $order );

if ( $show_customer_details ) {
	wc_get_template( 'order/order-details-customer.php', [ 'order' => $order ] );
}

